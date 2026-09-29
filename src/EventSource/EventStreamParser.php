<?php

declare(strict_types=1);

namespace CloudCastle\Curl\EventSource;

/**
 * Инкрементальный разбор потока `text/event-stream`.
 *
 * Принимает тело по чанкам произвольной длины (строка может разорваться
 * посередине, включая пару `\r\n`) и возвращает готовые события. Держит в
 * памяти только недочитанную строку и поля текущего события, поэтому поток
 * любой длины разбирается с постоянным расходом памяти.
 *
 * @api
 */
final class EventStreamParser
{
    /** Недочитанный хвост потока. */
    private string $buffer = '';

    /** @var list<string> строки данных текущего события */
    private array $data = [];

    /** Тип текущего события. */
    private string $type = '';

    /** Идентификатор последнего события. */
    private string $lastEventId = '';

    /** Задержка переподключения в мс или `null`. */
    private ?int $retry = null;

    /**
     * Принять очередной чанк потока.
     *
     * @param string $chunk фрагмент тела
     *
     * @return list<ServerSentEvent> события, завершённые этим чанком
     */
    public function push(string $chunk): array
    {
        $this->buffer .= $chunk;
        $events = [];

        while (($line = $this->nextLine()) !== null) {
            $event = $this->line($line);

            if ($event instanceof ServerSentEvent) {
                $events[] = $event;
            }
        }

        return $events;
    }

    /**
     * Идентификатор последнего события (для заголовка `Last-Event-ID`).
     *
     * @return string идентификатор (может быть пустым)
     */
    public function lastEventId(): string
    {
        return $this->lastEventId;
    }

    /**
     * Последняя рекомендованная сервером задержка переподключения.
     *
     * @return int|null миллисекунды или `null`
     */
    public function retry(): ?int
    {
        return $this->retry;
    }

    /**
     * Извлечь из буфера следующую завершённую строку.
     *
     * Одиночный `\r` в конце буфера не считается концом строки: следующий чанк
     * может начаться с `\n`.
     *
     * @return string|null строка без перевода или `null`, если строка не завершена
     */
    private function nextLine(): ?string
    {
        $position = strcspn($this->buffer, "\r\n");
        $length = \strlen($this->buffer);

        if ($position === $length || ($this->buffer[$position] === "\r" && $position + 1 === $length)) {
            return null;
        }

        $line = substr($this->buffer, 0, $position);
        $skip = substr($this->buffer, $position, 2) === "\r\n" ? 2 : 1;
        $this->buffer = substr($this->buffer, $position + $skip);

        return $line;
    }

    /**
     * Обработать строку потока.
     *
     * @param string $line строка без перевода
     *
     * @return ServerSentEvent|null событие, если строка его завершила
     */
    private function line(string $line): ?ServerSentEvent
    {
        if ($line === '') {
            return $this->dispatch();
        }

        $colon = strpos($line, ':');
        $field = $colon === false ? $line : substr($line, 0, $colon);
        $value = $colon === false ? '' : substr($line, $colon + 1);

        if (str_starts_with($value, ' ')) {
            $value = substr($value, 1);
        }

        match ($field) {
            'data' => $this->data[] = $value,
            'event' => $this->type = $value,
            'id' => $this->lastEventId = str_contains($value, "\0") ? $this->lastEventId : $value,
            'retry' => $this->retry = ctype_digit($value) ? (int) $value : $this->retry,
            default => null,
        };

        return null;
    }

    /**
     * Завершить текущее событие.
     *
     * @return ServerSentEvent|null событие или `null`, если данных не было
     */
    private function dispatch(): ?ServerSentEvent
    {
        $type = $this->type === '' ? 'message' : $this->type;
        $data = $this->data;
        $this->data = [];
        $this->type = '';

        if ($data === []) {
            return null;
        }

        return new ServerSentEvent(implode("\n", $data), $type, $this->lastEventId, $this->retry);
    }
}
