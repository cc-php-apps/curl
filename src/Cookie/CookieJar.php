<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Cookie;

use CloudCastle\Curl\Exception\CurlException;
use CloudCastle\Curl\Exception\JsonException;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Uri;

/**
 * Хранилище cookie между запросами (RFC 6265).
 *
 * Принимает cookie из заголовков `Set-Cookie` ответа, отдаёт применимые cookie
 * для заголовка `Cookie` следующего запроса, отбрасывает просроченные и умеет
 * сохранять/загружать постоянные cookie в файл (JSON).
 *
 * @api
 */
final class CookieJar
{
    /**
     * @var array<string, Cookie> cookie по ключу хранения
     */
    private array $cookies = [];

    /**
     * Сохранить cookie в хранилище (заменяя одноимённую по домену и пути).
     *
     * @param Cookie $cookie сохраняемая cookie
     */
    public function store(Cookie $cookie): void
    {
        $this->cookies[$cookie->storageKey()] = $cookie;
    }

    /**
     * Принять cookie из заголовков ответа.
     *
     * @param Uri $requestUri адрес запроса
     * @param Headers $headers заголовки ответа
     * @param int|null $now текущее Unix-время (по умолчанию — системное)
     */
    public function setFromResponse(Uri $requestUri, Headers $headers, ?int $now = null): void
    {
        $now ??= time();

        foreach ($headers->get('Set-Cookie') as $line) {
            $cookie = CookieParser::parse($line, $requestUri, $now);

            if (!$cookie instanceof Cookie) {
                continue;
            }

            if ($cookie->isExpired($now)) {
                unset($this->cookies[$cookie->storageKey()]);

                continue;
            }

            $this->store($cookie);
        }
    }

    /**
     * Значение заголовка `Cookie` для адреса.
     *
     * @param Uri $uri адрес запроса
     * @param int|null $now текущее Unix-время (по умолчанию — системное)
     *
     * @return string значение заголовка (пустая строка, если применимых cookie нет)
     */
    public function cookieHeader(Uri $uri, ?int $now = null): string
    {
        $now ??= time();
        $pairs = [];

        foreach ($this->cookies as $cookie) {
            if ($cookie->matches($uri, $now)) {
                $pairs[] = $cookie->toHeaderPair();
            }
        }

        return implode('; ', $pairs);
    }

    /**
     * Все хранящиеся cookie.
     *
     * @return list<Cookie> список cookie
     */
    public function all(): array
    {
        return array_values($this->cookies);
    }

    /**
     * Число хранящихся cookie.
     *
     * @return int количество cookie
     */
    public function count(): int
    {
        return \count($this->cookies);
    }

    /**
     * Очистить хранилище.
     */
    public function clear(): void
    {
        $this->cookies = [];
    }

    /**
     * Удалить сессионные (без срока жизни) cookie.
     */
    public function clearSession(): void
    {
        foreach ($this->cookies as $key => $cookie) {
            if ($cookie->isSession()) {
                unset($this->cookies[$key]);
            }
        }
    }

    /**
     * Сохранить постоянные cookie в файл (JSON).
     *
     * Сессионные cookie не сохраняются.
     *
     * @param string $path путь к файлу
     *
     * @throws JsonException если данные не кодируются
     * @throws CurlException если файл не записывается
     */
    public function saveTo(string $path): void
    {
        $data = [];

        foreach ($this->cookies as $cookie) {
            if (!$cookie->isSession()) {
                $data[] = $cookie->toArray();
            }
        }

        try {
            $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
        } catch (\JsonException $e) {
            throw JsonException::encodeFailed($e->getMessage());
        }

        if (@file_put_contents($path, $json) === false) {
            throw new CurlException(sprintf('Не удалось сохранить cookie в файл "%s".', $path));
        }
    }

    /**
     * Загрузить cookie из файла (JSON), созданного {@see CookieJar::saveTo()}.
     *
     * @param string $path путь к файлу
     *
     * @throws CurlException если файл не читается
     * @throws JsonException если содержимое не декодируется
     */
    public function loadFrom(string $path): void
    {
        $json = @file_get_contents($path);

        if ($json === false) {
            throw new CurlException(sprintf('Не удалось прочитать файл cookie "%s".', $path));
        }

        try {
            /**
             * @var list<array{
             *     name: string,
             *     value: string,
             *     domain: string,
             *     path: string,
             *     expires: int|null,
             *     secure: bool,
             *     httpOnly: bool,
             *     hostOnly: bool
             * }> $data
             */
            $data = json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw JsonException::decodeFailed($e->getMessage());
        }

        foreach ($data as $row) {
            $this->store(Cookie::fromArray($row));
        }
    }
}
