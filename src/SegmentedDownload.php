<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

use CloudCastle\Curl\Contract\CurlExceptionInterface;
use CloudCastle\Curl\Exception\CurlException;

/**
 * Ускоренная загрузка файла параллельными диапазонами (`Range`).
 *
 * Узнаёт размер файла запросом `HEAD` и, если сервер поддерживает диапазоны
 * (`Accept-Ranges: bytes`), качает его `$segments` частями одновременно через
 * {@see Pool}. Каждая часть пишется прямо в файл назначения по своему смещению
 * — без временных файлов и склейки, память не растёт с размером файла. Если
 * диапазоны не поддерживаются или файл меньше числа частей, выполняется
 * обычная потоковая загрузка одним запросом.
 *
 * @api
 */
final class SegmentedDownload
{
    /**
     * @param Client $client клиент, выполняющий запросы
     * @param positive-int $segments число параллельных частей
     */
    public function __construct(private readonly Client $client, private readonly int $segments = 4)
    {
    }

    /**
     * Скачать файл в указанный путь.
     *
     * @param string $url адрес файла
     * @param string $destination путь назначения
     *
     * @return int размер файла в байтах
     *
     * @throws CurlException если файл не открывается, часть не загрузилась или сервер вернул не диапазон
     */
    public function download(string $url, string $destination): int
    {
        $head = $this->client->request($url)->head()->throwIfError();
        $length = (int) $head->header('Content-Length');

        $output = @fopen($destination, 'wb');

        if ($output === false) {
            throw new CurlException(sprintf('Не удалось открыть файл назначения "%s".', $destination));
        }

        try {
            if (strtolower($head->header('Accept-Ranges')) !== 'bytes' || $length < $this->segments) {
                return $this->whole($url, $output);
            }

            $this->fetch($url, $output, $length);
        } finally {
            fclose($output);
        }

        return $length;
    }

    /**
     * Загрузить файл одним запросом (сервер не поддерживает диапазоны или файл мал).
     *
     * @param string $url адрес файла
     * @param resource $output открытый файл назначения
     *
     * @return int число записанных байт
     *
     * @throws CurlExceptionInterface при ошибке загрузки
     */
    private function whole(string $url, mixed $output): int
    {
        $written = 0;

        $this->client->request($url)
            ->withSink(static function (string $chunk) use ($output, &$written): void {
                fwrite($output, $chunk);
                $written += \strlen($chunk);
            })
            ->get()
            ->throwIfError();

        return $written;
    }

    /**
     * Загрузить части параллельно, записывая каждую по её смещению.
     *
     * @param string $url адрес файла
     * @param resource $output открытый файл назначения
     * @param int $length размер файла
     *
     * @throws CurlException если часть не загрузилась
     */
    private function fetch(string $url, mixed $output, int $length): void
    {
        $pool = $this->client->pool($this->segments);
        $size = intdiv($length + $this->segments - 1, $this->segments);

        for ($start = 0; $start < $length; $start += $size) {
            $range = 'bytes=' . $start . '-' . (min($length, $start + $size) - 1);
            $pool->addRequest($this->client->request($url)
                ->withHeader('Range', $range)
                ->withSink($this->writer($output, $start))
                ->build());
        }

        foreach ($pool->send() as $result) {
            if ($result->response()?->status() !== 206) {
                throw new CurlException(
                    sprintf('Не удалось загрузить часть файла "%s".', $url),
                    previous: $result->error(),
                );
            }
        }
    }

    /**
     * Приёмник части: пишет чанки в файл, начиная с заданного смещения.
     *
     * @param resource $output открытый файл назначения
     * @param int $offset смещение начала части
     *
     * @return \Closure(string): void приёмник чанков
     */
    private function writer(mixed $output, int $offset): \Closure
    {
        return static function (string $chunk) use ($output, &$offset): void {
            fseek($output, $offset);
            fwrite($output, $chunk);
            $offset += \strlen($chunk);
        };
    }
}
