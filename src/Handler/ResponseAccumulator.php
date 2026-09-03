<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Handler;

use CloudCastle\Curl\Exception\CurlException;

/**
 * Накопитель тела и заголовков ответа для потоковых колбэков cURL.
 *
 * Принимает данные по мере поступления (`CURLOPT_HEADERFUNCTION`,
 * `CURLOPT_WRITEFUNCTION`): заголовки собираются построчно, тело либо буферизуется
 * в памяти, либо потоково пишется в приёмник (файл или обработчик чанков).
 * Как только объём тела превышает предел, приём прерывается — это ограничивает
 * потребление памяти сверху ещё во время загрузки.
 *
 * @internal
 */
final class ResponseAccumulator
{
    /**
     * Обработчик чанков тела или `null` (предвычислен, чтобы не проверять тип на каждый чанк).
     *
     * @var (callable(string): void)|null
     */
    private readonly mixed $chunkHandler;

    /**
     * @var list<string> накопленные строки заголовков (с завершающими CRLF)
     */
    private array $headerLines = [];

    /** Тело, накопленное в памяти (пусто при записи в приёмник). */
    private string $body = '';

    /** Число принятых байт тела. */
    private int $received = 0;

    /** Признак превышения лимита размера. */
    private bool $overflowed = false;

    /**
     * Открытый файловый ресурс приёмника или `null`.
     *
     * @var resource|null
     */
    private mixed $sinkStream = null;

    /**
     * @param int $maxSize предел размера тела в байтах
     * @param string|(callable(string): void)|null $sink приёмник тела (путь к файлу, обработчик чанков или `null`)
     * @param bool $append дописывать ли в конец файла (режим докачки)
     *
     * @throws CurlException если файл-приёмник не открывается
     */
    public function __construct(
        private readonly int $maxSize,
        private readonly mixed $sink = null,
        bool $append = false,
    ) {
        $this->chunkHandler = is_callable($sink) ? $sink : null;

        if (is_string($sink)) {
            $stream = @fopen($sink, $append ? 'ab' : 'wb');

            if ($stream === false) {
                throw new CurlException(sprintf('Не удалось открыть файл-приёмник "%s".', $sink));
            }

            $this->sinkStream = $stream;
        }
    }

    /**
     * Принять строку заголовка (колбэк `CURLOPT_HEADERFUNCTION`).
     *
     * @param string $line строка заголовка
     *
     * @return int число обработанных байт (требование cURL)
     */
    public function pushHeader(string $line): int
    {
        $this->headerLines[] = $line;

        return strlen($line);
    }

    /**
     * Принять фрагмент тела (колбэк `CURLOPT_WRITEFUNCTION`).
     *
     * @param string $chunk фрагмент тела
     *
     * @return int число записанных байт; значение меньше длины фрагмента прерывает обмен
     */
    public function pushBody(string $chunk): int
    {
        $length = strlen($chunk);
        $this->received += $length;

        if ($this->received > $this->maxSize) {
            $this->overflowed = true;

            return -1;
        }

        if ($this->chunkHandler !== null) {
            ($this->chunkHandler)($chunk);

            return $length;
        }

        if ($this->sinkStream !== null) {
            fwrite($this->sinkStream, $chunk);

            return $length;
        }

        $this->body .= $chunk;

        return $length;
    }

    /**
     * Строки заголовков в порядке поступления.
     *
     * @return list<string> строки заголовков
     */
    public function headerLines(): array
    {
        return $this->headerLines;
    }

    /**
     * Тело, накопленное в памяти.
     *
     * @return string тело (пустое при записи в приёмник)
     */
    public function body(): string
    {
        return $this->body;
    }

    /**
     * Было ли превышение лимита размера.
     *
     * @return bool `true`, если приём прерван из-за размера
     */
    public function overflowed(): bool
    {
        return $this->overflowed;
    }

    /**
     * Пишется ли тело в приёмник (а не в память).
     *
     * @return bool `true`, если задан файл или обработчик чанков
     */
    public function usesSink(): bool
    {
        return $this->sink !== null;
    }

    /**
     * Закрыть файловый ресурс приёмника (если открыт).
     */
    public function close(): void
    {
        if (\is_resource($this->sinkStream)) {
            fclose($this->sinkStream);
            $this->sinkStream = null;
        }
    }
}
