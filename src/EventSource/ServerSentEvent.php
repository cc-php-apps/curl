<?php

declare(strict_types=1);

namespace CloudCastle\Curl\EventSource;

/**
 * Событие потока Server-Sent Events (HTML Living Standard, раздел 9.2).
 *
 * @api
 */
final class ServerSentEvent
{
    /**
     * @param string $data данные события (многострочные поля `data` склеены через `\n`)
     * @param string $type тип события (`message` по умолчанию)
     * @param string $eventId идентификатор последнего события потока
     * @param int|null $retry рекомендованная сервером задержка переподключения в мс или `null`
     */
    public function __construct(
        private readonly string $data,
        private readonly string $type = 'message',
        private readonly string $eventId = '',
        private readonly ?int $retry = null,
    ) {
    }

    /**
     * Данные события.
     *
     * @return string данные
     */
    public function data(): string
    {
        return $this->data;
    }

    /**
     * Тип события.
     *
     * @return string тип (`message`, если сервер не указал поле `event`)
     */
    public function type(): string
    {
        return $this->type;
    }

    /**
     * Идентификатор последнего события.
     *
     * @return string идентификатор (может быть пустым)
     */
    public function eventId(): string
    {
        return $this->eventId;
    }

    /**
     * Рекомендованная задержка переподключения.
     *
     * @return int|null миллисекунды или `null`
     */
    public function retry(): ?int
    {
        return $this->retry;
    }
}
