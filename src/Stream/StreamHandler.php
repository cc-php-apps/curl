<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Stream;

use CloudCastle\Curl\Contract\HandlerInterface;
use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\Exception\ResponseSizeException;
use CloudCastle\Curl\Exception\TimeoutException;
use CloudCastle\Curl\Handler\HeaderParser;
use CloudCastle\Curl\Handler\ResponseAccumulator;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Security\Redactor;
use CloudCastle\Curl\Timing;

/**
 * Обработчик на потоковых обёртках PHP — транспорт для окружений без ext-curl.
 *
 * Выполняет обмен через `fopen()` с контекстом `http`/`ssl`, читает тело
 * фрагментами в {@see ResponseAccumulator}: лимит размера, приёмник в файл или
 * обработчик чанков, `onHeaders` и прогресс работают так же, как в
 * {@see \CloudCastle\Curl\Handler\CurlHandler}. Все middleware (повторы,
 * перенаправления, SSRF, cookie, кэш) подключаются к нему без изменений.
 *
 * @api
 */
final class StreamHandler implements HandlerInterface
{
    /**
     * Размер читаемого фрагмента тела.
     */
    private const CHUNK = 65_536;

    /**
     * @param StreamContextFactory $contexts построитель контекста
     * @param Redactor $redactor редактор секретов для сообщений об ошибках
     */
    public function __construct(
        private readonly StreamContextFactory $contexts = new StreamContextFactory(),
        private readonly Redactor $redactor = new Redactor(),
    ) {
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function handle(Request $request): Response
    {
        [$url, $options] = $this->contexts->create($request);
        $started = microtime(true);
        $accumulator = new ResponseAccumulator(
            $request->options()->maxResponseSize(),
            $request->sink(),
            $request->resumeFrom() > 0,
            $request->onHeaders(),
        );

        try {
            $stream = $this->open($request, $url, $options);
            $firstByte = $this->elapsed($started);

            try {
                $this->transfer($request, $stream, $accumulator);
            } finally {
                fclose($stream);
            }
        } finally {
            $accumulator->close();
        }

        return $this->finish($request, $accumulator, $firstByte, $this->elapsed($started));
    }

    /**
     * Открыть поток ответа.
     *
     * @param Request $request запрос
     * @param string $url адрес подключения
     * @param array<string, array<string, mixed>> $options опции контекста
     *
     * @return resource поток ответа
     *
     * @throws NetworkException если соединение не установлено
     */
    private function open(Request $request, string $url, array $options): mixed
    {
        error_clear_last();
        $stream = @fopen($url, 'rb', false, stream_context_create($options));

        if ($stream === false) {
            $error = error_get_last()['message'] ?? 'соединение не установлено';

            throw $this->networkError($request, $error);
        }

        return $stream;
    }

    /**
     * Передать заголовки и тело ответа в накопитель.
     *
     * @param Request $request запрос
     * @param resource $stream поток ответа
     * @param ResponseAccumulator $accumulator накопитель
     *
     * @throws TimeoutException если истёк таймаут чтения
     */
    private function transfer(Request $request, mixed $stream, ResponseAccumulator $accumulator): void
    {
        $meta = stream_get_meta_data($stream);
        /** @var list<string> $lines */
        $lines = $meta['wrapper_data'] ?? [];

        foreach ($lines as $line) {
            $accumulator->pushHeader($line . "\r\n");
        }

        if ($accumulator->pushHeader("\r\n") === 0) {
            return;
        }

        $total = $this->contentLength($accumulator);
        $received = 0;
        $progress = $request->progress();

        while (!feof($stream)) {
            $chunk = (string) fread($stream, self::CHUNK);

            if (stream_get_meta_data($stream)['timed_out']) {
                throw TimeoutException::forRequest(
                    $request->method(),
                    $this->redactor->redactUrl((string) $request->uri()),
                    $request->options()->timeout(),
                    CURLE_OPERATION_TIMEDOUT,
                );
            }

            $received += \strlen($chunk);

            if ($chunk !== '' && $accumulator->pushBody($chunk) !== \strlen($chunk)) {
                return;
            }

            if ($progress !== null) {
                $progress($total, $received, 0, 0);
            }
        }
    }

    /**
     * Объявленная длина тела.
     *
     * @param ResponseAccumulator $accumulator накопитель с заголовками
     *
     * @return int длина или `0`, если не объявлена
     */
    private function contentLength(ResponseAccumulator $accumulator): int
    {
        return (int) HeaderParser::parse($accumulator->headerLines())['headers']->first('Content-Length', '0');
    }

    /**
     * Построить ответ.
     *
     * @param Request $request запрос
     * @param ResponseAccumulator $accumulator накопитель
     * @param float $firstByte время до первого байта, с
     * @param float $total полное время, с
     *
     * @return Response ответ
     *
     * @throws ResponseSizeException если тело превысило лимит
     */
    private function finish(
        Request $request,
        ResponseAccumulator $accumulator,
        float $firstByte,
        float $total,
    ): Response {
        if ($accumulator->overflowed()) {
            throw ResponseSizeException::exceeded($request->options()->maxResponseSize());
        }

        $head = HeaderParser::parse($accumulator->headerLines());
        $sink = $request->sink();

        return new Response(
            $head['status'],
            $head['reason'],
            $head['headers'],
            $accumulator->body(),
            new Timing(startTransfer: $firstByte, total: $total),
            (string) $request->uri(),
            \is_string($sink) ? $sink : null,
            ['transport' => 'stream', 'http_code' => $head['status']],
        );
    }

    /**
     * Секунды, прошедшие с отметки времени.
     *
     * @param float $started отметка `microtime(true)`
     *
     * @return float прошедшее время, с
     */
    private function elapsed(float $started): float
    {
        return microtime(true) - $started;
    }

    /**
     * Сетевая ошибка с очищенным от секретов адресом.
     *
     * @param Request $request запрос
     * @param string $error текст ошибки PHP
     *
     * @return NetworkException исключение
     */
    private function networkError(Request $request, string $error): NetworkException
    {
        return NetworkException::fromCurl(
            $request->method(),
            $this->redactor->redactUrl((string) $request->uri()),
            $this->redactor->redactString($error),
            CURLE_COULDNT_CONNECT,
        );
    }
}
