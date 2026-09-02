<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Exception;

/**
 * Ошибка кодирования или декодирования JSON.
 *
 * Возникает при формировании тела `asJson()` из некодируемых данных либо при
 * разборе тела ответа методом `Response::json()`.
 *
 * @api
 */
final class JsonException extends CurlException
{
    /**
     * Не удалось закодировать данные в JSON.
     *
     * @param string $reason сообщение исходной ошибки JSON
     *
     * @return self исключение с описанием
     */
    public static function encodeFailed(string $reason): self
    {
        return new self(sprintf('Не удалось закодировать данные в JSON: %s.', $reason));
    }

    /**
     * Не удалось декодировать тело ответа из JSON.
     *
     * @param string $reason сообщение исходной ошибки JSON
     *
     * @return self исключение с описанием
     */
    public static function decodeFailed(string $reason): self
    {
        return new self(sprintf('Не удалось декодировать JSON: %s.', $reason));
    }
}
