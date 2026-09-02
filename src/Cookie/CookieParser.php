<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Cookie;

use CloudCastle\Curl\Uri;

/**
 * Разбор заголовка `Set-Cookie` в объект {@see Cookie} (RFC 6265, §5).
 *
 * Учитывает атрибуты `Expires`, `Max-Age` (приоритетнее `Expires`), `Domain`,
 * `Path`, `Secure`, `HttpOnly`. Cookie с `Domain`, не покрывающим хост запроса,
 * отклоняется — это защищает от навязывания cookie чужим доменом.
 *
 * @internal
 */
final class CookieParser
{
    /**
     * Разобрать значение заголовка `Set-Cookie`.
     *
     * @param string $header значение `Set-Cookie`
     * @param Uri $requestUri адрес запроса, из которого пришла cookie
     * @param int $now текущее Unix-время
     *
     * @return Cookie|null разобранная cookie или `null`, если она некорректна
     */
    public static function parse(string $header, Uri $requestUri, int $now): ?Cookie
    {
        $parts = explode(';', $header);
        $first = array_shift($parts);

        if (!str_contains($first, '=')) {
            return null;
        }

        $pair = explode('=', $first, 2);
        $name = trim($pair[0]);
        $value = $pair[1] ?? '';

        if ($name === '') {
            return null;
        }

        $attributes = self::attributes($parts);
        $domain = self::resolveDomain($attributes, $requestUri->host());

        if ($domain === null) {
            return null;
        }

        return new Cookie(
            $name,
            trim($value),
            $domain['domain'],
            self::resolvePath($attributes, $requestUri->path()),
            self::resolveExpiry($attributes, $now),
            isset($attributes['secure']),
            isset($attributes['httponly']),
            $domain['hostOnly'],
        );
    }

    /**
     * Разобрать атрибуты cookie в карту «ключ → значение».
     *
     * @param list<string> $parts части заголовка после пары «имя=значение»
     *
     * @return array<string, string> атрибуты (ключи в нижнем регистре)
     */
    private static function attributes(array $parts): array
    {
        $attributes = [];

        foreach ($parts as $part) {
            $pair = explode('=', $part, 2);
            $key = strtolower(trim($pair[0]));

            if ($key !== '') {
                $attributes[$key] = isset($pair[1]) ? trim($pair[1]) : '';
            }
        }

        return $attributes;
    }

    /**
     * Определить домен и признак host-only.
     *
     * @param array<string, string> $attributes атрибуты cookie
     * @param string $host хост запроса
     *
     * @return array{domain: string, hostOnly: bool}|null домен или `null`, если он не покрывает хост
     */
    private static function resolveDomain(array $attributes, string $host): ?array
    {
        $domain = $attributes['domain'] ?? '';

        if ($domain === '') {
            return ['domain' => $host, 'hostOnly' => true];
        }

        $domain = strtolower(ltrim($domain, '.'));

        if ($host === $domain || str_ends_with($host, '.' . $domain)) {
            return ['domain' => $domain, 'hostOnly' => false];
        }

        return null;
    }

    /**
     * Определить путь области действия cookie.
     *
     * @param array<string, string> $attributes атрибуты cookie
     * @param string $requestPath путь запроса
     *
     * @return string путь области действия
     */
    private static function resolvePath(array $attributes, string $requestPath): string
    {
        $path = $attributes['path'] ?? '';

        if ($path !== '' && str_starts_with($path, '/')) {
            return $path;
        }

        if (!str_starts_with($requestPath, '/')) {
            return '/';
        }

        $segments = explode('/', $requestPath);
        array_pop($segments);
        $prefix = implode('/', $segments);

        return $prefix === '' ? '/' : $prefix;
    }

    /**
     * Определить срок жизни cookie (`Max-Age` приоритетнее `Expires`).
     *
     * @param array<string, string> $attributes атрибуты cookie
     * @param int $now текущее Unix-время
     *
     * @return int|null метка истечения или `null` для сессионной cookie
     */
    private static function resolveExpiry(array $attributes, int $now): ?int
    {
        $maxAge = filter_var($attributes['max-age'] ?? '', FILTER_VALIDATE_INT);

        if ($maxAge !== false) {
            return $now + $maxAge;
        }

        if (isset($attributes['expires'])) {
            $timestamp = strtotime($attributes['expires']);

            return $timestamp === false ? null : $timestamp;
        }

        return null;
    }
}
