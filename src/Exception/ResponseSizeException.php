<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Exception;

/**
 * Размер ответа превысил допустимый предел.
 *
 * Защищает потребителя от исчерпания памяти при загрузке слишком большого тела:
 * приём прерывается, как только объём превышает `maxResponseSize`.
 *
 * @api
 */
final class ResponseSizeException extends CurlException
{
    /**
     * Тело ответа превысило лимит.
     *
     * @param int $limit предел размера в байтах
     *
     * @return self исключение с описанием
     */
    public static function exceeded(int $limit): self
    {
        return new self(sprintf('Размер ответа превысил допустимый предел %d байт.', $limit));
    }
}
