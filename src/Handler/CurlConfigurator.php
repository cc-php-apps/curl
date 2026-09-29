<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Handler;

use CloudCastle\Curl\Request;

/**
 * Сборка полного набора опций cURL для дескриптора, включая живые колбэки.
 *
 * Дополняет чистые опции {@see CurlOptionsBuilder} привязкой приёма данных к
 * {@see ResponseAccumulator}, обратным вызовом прогресса и потоком выгрузки.
 * Используется и синхронным {@see CurlHandler}, и параллельным пулом, поэтому
 * логика формирования опций живёт в одном месте.
 *
 * @internal
 */
final class CurlConfigurator
{
    /**
     * @param CurlOptionsBuilder $optionsBuilder построитель чистых опций
     */
    public function __construct(private readonly CurlOptionsBuilder $optionsBuilder = new CurlOptionsBuilder())
    {
    }

    /**
     * Собрать опции cURL для запроса.
     *
     * Дескриптор `$handle` в колбэках приёма данных не используется, но обязан
     * присутствовать первым параметром — этого требует сигнатура колбэков cURL.
     *
     * @param Request $request запрос
     * @param ResponseAccumulator $accumulator накопитель ответа
     * @param resource|null $upload открытый поток выгрузки или `null`
     *
     * @return array<int, mixed> опции cURL
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function configure(Request $request, ResponseAccumulator $accumulator, mixed $upload): array
    {
        $options = array_replace($this->optionsBuilder->build($request), $this->receivers($accumulator));
        $options += $this->progressOptions($request, $accumulator);

        return $options + $this->uploadOptions($request, $upload);
    }

    /**
     * Опции приёма заголовков и тела в накопитель.
     *
     * Файл-приёмник отдаётся cURL напрямую (`CURLOPT_FILE`): тело пишется
     * нативно, без колбэка и промежуточных строк PHP.
     *
     * @param ResponseAccumulator $accumulator накопитель ответа
     *
     * @return array<int, mixed> колбэки приёма данных и файл-приёмник
     */
    public function receivers(ResponseAccumulator $accumulator): array
    {
        $file = $accumulator->fileStream();

        $body = $file === null ? [CURLOPT_WRITEFUNCTION => $this->bodySink($accumulator)] : [CURLOPT_FILE => $file];

        return [CURLOPT_HEADERFUNCTION => $this->headerSink($accumulator)] + $body;
    }

    /**
     * Колбэк приёма строк заголовков.
     *
     * @param ResponseAccumulator $accumulator накопитель ответа
     *
     * @return callable(\CurlHandle, string): int колбэк `CURLOPT_HEADERFUNCTION`
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    private function headerSink(ResponseAccumulator $accumulator): callable
    {
        return static fn (\CurlHandle $handle, string $line): int => $accumulator->pushHeader($line);
    }

    /**
     * Колбэк приёма фрагментов тела.
     *
     * @param ResponseAccumulator $accumulator накопитель ответа
     *
     * @return callable(\CurlHandle, string): int колбэк `CURLOPT_WRITEFUNCTION`
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    private function bodySink(ResponseAccumulator $accumulator): callable
    {
        return static fn (\CurlHandle $handle, string $chunk): int => $accumulator->pushBody($chunk);
    }

    /**
     * Опции колбэка прогресса.
     *
     * Колбэк нужен пользовательскому обработчику прогресса и файлу-приёмнику:
     * при записи в файл предел размера тела сверяется по счётчику прогресса.
     *
     * @param Request $request запрос
     * @param ResponseAccumulator $accumulator накопитель ответа
     *
     * @return array<int, mixed> опции прогресса (пусто, если колбэк не нужен)
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    private function progressOptions(Request $request, ResponseAccumulator $accumulator): array
    {
        $progress = $request->progress();

        if ($progress === null && $accumulator->fileStream() === null) {
            return [];
        }

        $callback = static function (
            \CurlHandle $handle,
            int $downloadTotal,
            int $downloadNow,
            int $uploadTotal,
            int $uploadNow,
        ) use (
            $progress,
            $accumulator
        ): int {
            if ($accumulator->exceeds($downloadNow)) {
                return 1;
            }

            if ($progress !== null) {
                $progress($downloadTotal, $downloadNow, $uploadTotal, $uploadNow);
            }

            return 0;
        };

        return [CURLOPT_NOPROGRESS => false, CURLOPT_PROGRESSFUNCTION => $callback];
    }

    /**
     * Опции потоковой выгрузки.
     *
     * @param Request $request запрос
     * @param resource|null $upload открытый поток выгрузки или `null`
     *
     * @return array<int, mixed> опции выгрузки (пусто, если потока нет)
     */
    private function uploadOptions(Request $request, mixed $upload): array
    {
        if ($upload === null) {
            return [];
        }

        $options = [
            CURLOPT_UPLOAD => true,
            CURLOPT_INFILE => $upload,
        ];

        $size = $request->body()->size();

        if ($size !== null) {
            $options[CURLOPT_INFILESIZE] = $size;
        }

        return $options;
    }
}
