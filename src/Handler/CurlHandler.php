<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Handler;

use CloudCastle\Curl\Contract\HandlerInterface;
use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\Exception\ResponseSizeException;
use CloudCastle\Curl\Exception\TimeoutException;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Security\Redactor;
use CloudCastle\Curl\Timing;

/**
 * Обработчик на основе расширения cURL.
 *
 * Выполняет один сетевой обмен: собирает опции {@see CurlOptionsBuilder},
 * потоково принимает заголовки и тело через {@see ResponseAccumulator} (память
 * ограничена сверху ещё во время загрузки) и восстанавливает {@see Response}
 * с таймингами. Перенаправления и повторы не выполняются — это задача middleware.
 *
 * Функции `curl_*` вызываются без указания пространства имён, поэтому в тестах
 * их можно подменить, не выходя в сеть.
 *
 * @api
 */
final class CurlHandler implements HandlerInterface
{
    /**
     * Переиспользуемый дескриптор cURL.
     *
     * Сохраняется между обменами: `curl_reset` очищает опции, но не рвёт
     * TCP/TLS-соединения — cURL держит их в своём пуле, поэтому повторные запросы
     * к тому же хосту переиспользуют соединение (keep-alive) без нового
     * рукопожатия. Опции безопасности (проверка TLS и прочее) выставляются заново
     * на каждом обмене {@see CurlConfigurator::configure()}, так что сброс не
     * ослабляет защиту.
     */
    private ?\CurlHandle $handle = null;

    /**
     * @param CurlConfigurator $configurator сборщик опций cURL
     * @param Redactor|null $redactor редактор секретов для сообщений об ошибках (`null` — стандартный)
     */
    public function __construct(
        private readonly CurlConfigurator $configurator = new CurlConfigurator(),
        private ?Redactor $redactor = null,
    ) {
    }

    /**
     * Освободить переиспользуемый дескриптор при уничтожении обработчика.
     *
     * `curl_close()` не вызывается: с PHP 8.0 функция бездействует, а с 8.5
     * объявлена устаревшей — сброс ссылки отдаёт ресурс сборщику мусора.
     */
    public function __destruct()
    {
        $this->handle = null;
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function handle(Request $request): Response
    {
        $this->delay($request->options()->tuning()->delay());
        $handle = $this->acquireHandle();

        $accumulator = new ResponseAccumulator(
            $request->options()->maxResponseSize(),
            $request->sink(),
            $request->resumeFrom() > 0,
            $request->onHeaders(),
        );

        $upload = $this->openUpload($request);

        try {
            $result = $this->exchange($handle, $request, $accumulator, $upload);
        } finally {
            $accumulator->close();
            $this->closeUpload($upload);
            $request->options()->tuning()->verbose()?->flush();
        }

        return $this->finish($request, $accumulator, $result);
    }

    /**
     * Выдержать паузу перед отправкой, если она задана.
     *
     * @param float $seconds задержка в секундах
     */
    private function delay(float $seconds): void
    {
        if ($seconds > 0.0) {
            usleep((int) round($seconds * 1_000_000.0));
        }
    }

    /**
     * Получить дескриптор cURL для обмена.
     *
     * Существующий дескриптор переиспользуется после `curl_reset` (сохраняя пул
     * соединений для keep-alive); при первом обращении создаётся новый.
     *
     * @return \CurlHandle готовый к настройке дескриптор
     *
     * @throws NetworkException если создать дескриптор не удалось
     */
    private function acquireHandle(): \CurlHandle
    {
        if ($this->handle instanceof \CurlHandle) {
            curl_reset($this->handle);

            return $this->handle;
        }

        $handle = curl_init();

        if ($handle === false) {
            throw NetworkException::initFailed();
        }

        $this->handle = $handle;

        return $handle;
    }

    /**
     * Настроить дескриптор и выполнить обмен.
     *
     * @param \CurlHandle $handle дескриптор cURL
     * @param Request $request запрос
     * @param ResponseAccumulator $accumulator накопитель ответа
     * @param resource|null $upload открытый поток выгрузки или `null`
     *
     * @return array{bool, int, string, array<array-key, mixed>} результат, errno, текст ошибки, сведения
     */
    private function exchange(
        \CurlHandle $handle,
        Request $request,
        ResponseAccumulator $accumulator,
        mixed $upload,
    ): array {
        curl_setopt_array($handle, $this->configurator->configure($request, $accumulator, $upload));

        $succeeded = curl_exec($handle) !== false;

        return [$succeeded, curl_errno($handle), curl_error($handle), $this->info(curl_getinfo($handle))];
    }

    /**
     * Привести результат `curl_getinfo` к массиву.
     *
     * @param mixed $info результат `curl_getinfo`
     *
     * @return array<array-key, mixed> сведения о запросе
     */
    private function info(mixed $info): array
    {
        return is_array($info) ? $info : [];
    }

    /**
     * Открыть поток выгрузки, если тело запроса — файл.
     *
     * @param Request $request запрос
     *
     * @return resource|null открытый поток или `null`
     *
     * @throws NetworkException если файл не открывается
     */
    private function openUpload(Request $request): mixed
    {
        $path = $request->body()->uploadFile();

        if ($path === null) {
            return null;
        }

        $stream = @fopen($path, 'rb');

        if ($stream === false) {
            throw new NetworkException(sprintf('Не удалось открыть файл выгрузки "%s".', $path));
        }

        return $stream;
    }

    /**
     * Закрыть поток выгрузки.
     *
     * @param resource|null $upload поток выгрузки или `null`
     */
    private function closeUpload(mixed $upload): void
    {
        if ($upload !== null) {
            fclose($upload);
        }
    }

    /**
     * Построить ответ или выбросить исключение по результату обмена.
     *
     * @param Request $request запрос
     * @param ResponseAccumulator $accumulator накопитель ответа
     * @param array{bool, int, string, array<array-key, mixed>} $result результат обмена
     *
     * @return Response восстановленный ответ
     *
     * @throws ResponseSizeException если тело превысило лимит
     * @throws TimeoutException при таймауте
     * @throws NetworkException при иной сетевой ошибке
     */
    private function finish(Request $request, ResponseAccumulator $accumulator, array $result): Response
    {
        [$succeeded, $errno, $error, $info] = $result;

        if ($accumulator->overflowed()) {
            throw ResponseSizeException::exceeded($request->options()->maxResponseSize());
        }

        if (!$succeeded && !$accumulator->aborted()) {
            throw $this->networkError($request, $errno, $error);
        }

        $head = HeaderParser::parse($accumulator->headerLines());
        $status = $head['status'] > 0 ? $head['status'] : $this->intInfo($info, 'http_code');

        return new Response(
            $status,
            $head['reason'],
            $head['headers'],
            $accumulator->body(),
            Timing::fromCurlInfo($info),
            $this->stringInfo($info, 'url'),
            $accumulator->usesSink() && \is_string($request->sink()) ? $request->sink() : null,
            $info,
        );
    }

    /**
     * Классифицировать сетевую ошибку cURL.
     *
     * @param Request $request запрос
     * @param int $errno код ошибки cURL
     * @param string $error текст ошибки cURL
     *
     * @return NetworkException исключение нужного подтипа
     */
    private function networkError(Request $request, int $errno, string $error): NetworkException
    {
        $redactor = $this->redactor ??= new Redactor();
        $safeUrl = $redactor->redactUrl((string) $request->uri());
        $message = $redactor->redactString($error);

        if ($errno === CURLE_OPERATION_TIMEDOUT) {
            return TimeoutException::forRequest($request->method(), $safeUrl, $request->options()->timeout(), $errno);
        }

        return NetworkException::fromCurl($request->method(), $safeUrl, $message, $errno);
    }

    /**
     * Прочитать целочисленное поле из сведений cURL.
     *
     * @param array<array-key, mixed> $info результат `curl_getinfo`
     * @param string $key имя поля
     *
     * @return int значение или `0`
     */
    private function intInfo(array $info, string $key): int
    {
        return isset($info[$key]) && is_numeric($info[$key]) ? (int) $info[$key] : 0;
    }

    /**
     * Прочитать строковое поле из сведений cURL.
     *
     * @param array<array-key, mixed> $info результат `curl_getinfo`
     * @param string $key имя поля
     *
     * @return string значение или пустая строка
     */
    private function stringInfo(array $info, string $key): string
    {
        return isset($info[$key]) && is_string($info[$key]) ? $info[$key] : '';
    }
}
