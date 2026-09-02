<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Exception;

/**
 * Ошибка формирования запроса (до отправки в сеть).
 *
 * Возникает при некорректных входных данных: пустой или неразбираемый URL,
 * отсутствие хоста, недопустимая схема, неверный метод или тело.
 *
 * @api
 */
class RequestException extends CurlException
{
    /**
     * Недопустимый метод HTTP.
     *
     * @param string $method переданное имя метода
     *
     * @return self исключение с описанием
     */
    public static function invalidMethod(string $method): self
    {
        return new self(sprintf('Недопустимый метод HTTP: "%s".', $method));
    }

    /**
     * URL не удалось разобрать.
     *
     * @param string $url переданный URL
     *
     * @return self исключение с описанием
     */
    public static function malformedUrl(string $url): self
    {
        return new self(sprintf('Не удалось разобрать URL: "%s".', $url));
    }

    /**
     * В URL отсутствует хост.
     *
     * @param string $url переданный URL
     *
     * @return self исключение с описанием
     */
    public static function missingHost(string $url): self
    {
        return new self(sprintf('В URL отсутствует хост: "%s".', $url));
    }

    /**
     * Схема URL не входит в список разрешённых.
     *
     * @param string $scheme обнаруженная схема
     * @param list<string> $allowed разрешённые схемы
     *
     * @return self исключение с описанием
     */
    public static function disallowedScheme(string $scheme, array $allowed): self
    {
        return new self(sprintf(
            'Схема "%s" запрещена. Разрешены: %s.',
            $scheme,
            $allowed === [] ? '(нет)' : implode(', ', $allowed),
        ));
    }

    /**
     * Конфликт настроек тела запроса (например, JSON и multipart одновременно).
     *
     * @param string $reason причина конфликта
     *
     * @return self исключение с описанием
     */
    public static function conflictingBody(string $reason): self
    {
        return new self(sprintf('Некорректное тело запроса: %s.', $reason));
    }

    /**
     * Файл для выгрузки недоступен для чтения.
     *
     * @param string $path путь к файлу
     *
     * @return self исключение с описанием
     */
    public static function unreadableUploadFile(string $path): self
    {
        return new self(sprintf('Файл для выгрузки недоступен: "%s".', $path));
    }
}
