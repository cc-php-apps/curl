<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Cookie;

/**
 * Формат cookie-файла Netscape (`cookies.txt`), общий для curl, wget и браузеров.
 *
 * Позволяет обмениваться сессиями с утилитой `curl -b/-c`, импортировать cookie
 * из браузера и выгружать их для отладки. Поддерживается префикс `#HttpOnly_`.
 * Истёкшие записи при импорте пропускаются.
 *
 * @api
 */
final class NetscapeCookieFormat
{
    /**
     * Префикс HttpOnly-записи.
     */
    private const HTTP_ONLY = '#HttpOnly_';

    /**
     * Сериализовать cookie хранилища (включая сессионные — с истечением `0`).
     *
     * @param CookieJar $jar хранилище
     *
     * @return string содержимое файла
     */
    public static function export(CookieJar $jar): string
    {
        $lines = ['# Netscape HTTP Cookie File'];

        foreach ($jar->all() as $cookie) {
            $data = $cookie->toArray();
            $domain = $data['hostOnly'] ? $data['domain'] : '.' . $data['domain'];

            $lines[] = implode("\t", [
                ($data['httpOnly'] ? self::HTTP_ONLY : '') . $domain,
                $data['hostOnly'] ? 'FALSE' : 'TRUE',
                $data['path'],
                $data['secure'] ? 'TRUE' : 'FALSE',
                (string) ($data['expires'] ?? 0),
                $data['name'],
                $data['value'],
            ]);
        }

        return implode("\n", $lines) . "\n";
    }

    /**
     * Загрузить cookie из содержимого файла в хранилище.
     *
     * Комментарии, пустые и некорректные строки, а также истёкшие cookie
     * пропускаются.
     *
     * @param string $content содержимое файла
     * @param CookieJar $jar хранилище
     * @param int|null $now текущее время (Unix) или `null` для `time()`
     *
     * @return int число загруженных cookie
     */
    public static function import(string $content, CookieJar $jar, ?int $now = null): int
    {
        $now ??= time();
        $loaded = 0;

        foreach (explode("\n", $content) as $line) {
            $cookie = self::parse(rtrim($line, "\r"));

            if ($cookie instanceof Cookie && !$cookie->isExpired($now)) {
                $jar->store($cookie);
                ++$loaded;
            }
        }

        return $loaded;
    }

    /**
     * Разобрать одну строку файла.
     *
     * @param string $line строка
     *
     * @return Cookie|null cookie или `null` для комментария и некорректной строки
     */
    private static function parse(string $line): ?Cookie
    {
        $httpOnly = str_starts_with($line, self::HTTP_ONLY);
        $line = $httpOnly ? substr($line, \strlen(self::HTTP_ONLY)) : $line;
        $fields = explode("\t", $line);

        if (str_starts_with($line, '#') || \count($fields) !== 7) {
            return null;
        }

        [$domain, $subdomains, $path, $secure, $expires, $name, $value] = $fields;
        $expires = (int) $expires;

        return new Cookie(
            $name,
            $value,
            strtolower(ltrim($domain, '.')),
            $path,
            $expires === 0 ? null : $expires,
            $secure === 'TRUE',
            $httpOnly,
            $subdomains !== 'TRUE',
        );
    }
}
