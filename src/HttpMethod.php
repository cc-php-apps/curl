<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

/**
 * Метод HTTP-запроса.
 *
 * Перечислены стандартные методы; произвольный (например, WebDAV `PROPFIND`)
 * задаётся строкой через {@see HttpMethod::normalize()} на границе API, поэтому
 * пакет не ограничивает набор методов, но даёт типобезопасные константы.
 *
 * @api
 */
enum HttpMethod: string
{
    case Get = 'GET';
    case Head = 'HEAD';
    case Post = 'POST';
    case Put = 'PUT';
    case Patch = 'PATCH';
    case Delete = 'DELETE';
    case Options = 'OPTIONS';
    case Trace = 'TRACE';
    case Connect = 'CONNECT';

    /**
     * Привести имя метода к канонической форме (верхний регистр без пробелов).
     *
     * @param string $method имя метода в любом регистре
     *
     * @return non-empty-string нормализованное имя метода
     *
     * @throws \CloudCastle\Curl\Exception\RequestException если метод пуст или содержит недопустимые символы
     */
    public static function normalize(string $method): string
    {
        $normalized = strtoupper(trim($method));

        if ($normalized === '' || preg_match('/^[A-Z][A-Z0-9\-]*$/', $normalized) !== 1) {
            throw Exception\RequestException::invalidMethod($method);
        }

        return $normalized;
    }

    /**
     * Может ли метод по умолчанию нести тело запроса.
     *
     * @return bool `true` для методов, которым тело осмысленно (POST/PUT/PATCH/DELETE)
     */
    public function allowsBody(): bool
    {
        return match ($this) {
            self::Post, self::Put, self::Patch, self::Delete => true,
            default => false,
        };
    }
}
