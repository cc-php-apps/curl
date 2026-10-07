<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Exception;

/**
 * Истечение таймаута соединения или всего запроса.
 *
 * Частный случай сетевой ошибки (`CURLE_OPERATION_TIMEDOUT`), выделен отдельно,
 * чтобы отличать таймаут от прочих сбоев в стратегии повторов.
 *
 * @api
 */
final class TimeoutException extends NetworkException
{
    /**
     * Таймаут запроса.
     *
     * @param string $method метод запроса
     * @param string $safeUrl URL без учётных данных
     * @param float $seconds лимит времени в секундах
     * @param int $errno код ошибки cURL
     *
     * @return self исключение с описанием
     */
    public static function forRequest(string $method, string $safeUrl, float $seconds, int $errno): self
    {
        return new self(
            sprintf('Таймаут запроса %s %s: превышен лимит %.3f c.', $method, $safeUrl, $seconds),
            $errno,
            sprintf('таймаут: превышен лимит %.3f c', $seconds),
        );
    }
}
