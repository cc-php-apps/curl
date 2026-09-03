<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Exception;

/**
 * Ошибка разбора тела ответа в структурированный формат.
 *
 * Возникает при разборе тела методами {@see \CloudCastle\Curl\Response::xml()},
 * {@see \CloudCastle\Curl\Response::yaml()}, {@see \CloudCastle\Curl\Response::neon()}
 * и {@see \CloudCastle\Curl\Response::parsed()}: либо содержимое не соответствует
 * формату, либо заголовок `Content-Type` и содержимое указывают на разные форматы.
 *
 * @api
 */
final class ResponseFormatException extends CurlException
{
    /**
     * Не удалось разобрать тело в указанный формат.
     *
     * @param string $format имя формата (например, `XML`)
     * @param string $reason сообщение исходной ошибки разбора
     * @param \Throwable|null $previous исходное исключение парсера
     *
     * @return self исключение с описанием
     */
    public static function parseFailed(string $format, string $reason, ?\Throwable $previous = null): self
    {
        return new self(sprintf('Не удалось разобрать тело ответа как %s: %s.', $format, $reason), 0, $previous);
    }

    /**
     * Заголовок `Content-Type` и содержимое указывают на разные форматы.
     *
     * @param string $byContentType формат по заголовку `Content-Type`
     * @param string $byContent формат по содержимому тела
     *
     * @return self исключение с описанием
     */
    public static function ambiguous(string $byContentType, string $byContent): self
    {
        return new self(sprintf(
            'Неоднозначный формат тела: заголовок Content-Type указывает на «%s», а содержимое — на «%s».',
            $byContentType,
            $byContent,
        ));
    }
}
