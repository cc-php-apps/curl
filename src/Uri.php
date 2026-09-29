<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

use CloudCastle\Curl\Exception\RequestException;

/**
 * Неизменяемый разобранный URI.
 *
 * Хранит компоненты адреса (схему, учётные данные, хост, порт, путь, запрос,
 * фрагмент), даёт доступ к ним, позволяет менять запрос и умеет разрешать
 * относительную ссылку из ответа-перенаправления по правилам RFC 3986.
 *
 * @api
 */
final class Uri implements \Stringable
{
    /**
     * @param string $scheme схема в нижнем регистре (`http`, `https`)
     * @param string $userInfo учётные данные `user:pass` (могут быть пустыми)
     * @param string $host хост в нижнем регистре
     * @param int|null $port порт или `null`, если не задан
     * @param string $path путь (может быть пустым)
     * @param string $query строка запроса без ведущего `?`
     * @param string $fragment фрагмент без ведущего `#`
     */
    private function __construct(
        private readonly string $scheme,
        private readonly string $userInfo,
        private readonly string $host,
        private readonly ?int $port,
        private readonly string $path,
        private readonly string $query,
        private readonly string $fragment,
    ) {
    }

    /**
     * Разобрать URL в объект.
     *
     * @param string $url абсолютный URL
     *
     * @return self разобранный URI
     *
     * @throws RequestException если URL не разбирается
     */
    public static function parse(string $url): self
    {
        $parts = parse_url($url);

        if ($parts === false) {
            throw RequestException::malformedUrl($url);
        }

        $user = $parts['user'] ?? '';
        $pass = isset($parts['pass']) ? ':' . $parts['pass'] : '';

        return new self(
            strtolower($parts['scheme'] ?? ''),
            $user === '' ? '' : $user . $pass,
            self::asciiHost(strtolower($parts['host'] ?? '')),
            $parts['port'] ?? null,
            $parts['path'] ?? '',
            $parts['query'] ?? '',
            $parts['fragment'] ?? '',
        );
    }

    /**
     * Схема URI (в нижнем регистре).
     *
     * @return string схема (`http`, `https` или пустая строка)
     */
    public function scheme(): string
    {
        return $this->scheme;
    }

    /**
     * Хост URI (в нижнем регистре).
     *
     * @return string хост или пустая строка
     */
    public function host(): string
    {
        return $this->host;
    }

    /**
     * Порт URI.
     *
     * @return int|null порт или `null`, если не задан
     */
    public function port(): ?int
    {
        return $this->port;
    }

    /**
     * Эффективный порт: заданный явно либо порт схемы по умолчанию.
     *
     * @return int порт (`443` для `https`, иначе `80`)
     */
    public function effectivePort(): int
    {
        return $this->port ?? ($this->scheme === 'https' ? 443 : 80);
    }

    /**
     * Учётные данные URI (`user:pass`).
     *
     * @return string учётные данные или пустая строка
     */
    public function userInfo(): string
    {
        return $this->userInfo;
    }

    /**
     * Строка запроса URI.
     *
     * @return string запрос без ведущего `?`
     */
    public function query(): string
    {
        return $this->query;
    }

    /**
     * Путь URI.
     *
     * @return string путь (может быть пустым)
     */
    public function path(): string
    {
        return $this->path;
    }

    /**
     * Копия URI с добавленными параметрами запроса.
     *
     * Существующие параметры сохраняются; переданные значения дополняют строку
     * запроса. Массивы кодируются в формате `key[0]=...` (RFC 3986, rawurlencode).
     *
     * @param array<string, scalar|array<array-key, scalar>> $params параметры запроса
     *
     * @return self новый URI со слитой строкой запроса
     */
    public function withQueryParams(array $params): self
    {
        if ($params === []) {
            return $this;
        }

        $encoded = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        $query = $this->query === '' ? $encoded : $this->query . '&' . $encoded;

        return new self(
            $this->scheme,
            $this->userInfo,
            $this->host,
            $this->port,
            $this->path,
            $query,
            $this->fragment,
        );
    }

    /**
     * Копия URI без учётных данных пользователя.
     *
     * @return self новый URI без `userInfo`
     */
    public function withoutUserInfo(): self
    {
        if ($this->userInfo === '') {
            return $this;
        }

        return new self(
            $this->scheme,
            '',
            $this->host,
            $this->port,
            $this->path,
            $this->query,
            $this->fragment,
        );
    }

    /**
     * Разрешить ссылку из заголовка `Location` относительно текущего URI (RFC 3986).
     *
     * Абсолютная ссылка возвращается как есть; относительная дополняется схемой,
     * хостом и (при необходимости) базовым путём текущего URI.
     *
     * @param string $location значение заголовка `Location`
     *
     * @return self URI цели перенаправления
     *
     * @throws RequestException если ссылка не разбирается
     */
    public function resolve(string $location): self
    {
        $parts = parse_url($location);

        if ($parts === false) {
            throw RequestException::malformedUrl($location);
        }

        if (isset($parts['scheme'])) {
            return self::parse($location);
        }

        $host = isset($parts['host']) ? self::asciiHost(strtolower($parts['host'])) : $this->host;
        $userInfo = isset($parts['host']) ? '' : $this->userInfo;
        $port = isset($parts['host']) ? ($parts['port'] ?? null) : $this->port;
        $path = $this->resolvePath($parts['path'] ?? '', isset($parts['host']));
        $query = $parts['query'] ?? '';

        return new self(
            $this->scheme,
            $userInfo,
            $host,
            $port,
            $path,
            $query,
            $parts['fragment'] ?? '',
        );
    }

    /**
     * Вычислить итоговый путь при разрешении относительной ссылки.
     *
     * @param string $target путь из ссылки (может быть пустым, абсолютным или относительным)
     * @param bool $hasHost задан ли в ссылке собственный хост
     *
     * @return string нормализованный путь
     */
    private function resolvePath(string $target, bool $hasHost): string
    {
        if ($target === '') {
            return $hasHost ? '/' : $this->path;
        }

        if (str_starts_with($target, '/')) {
            return $this->removeDotSegments($target);
        }

        $base = $this->path;
        $slash = strrpos($base, '/');
        $prefix = $slash === false ? '/' : substr($base, 0, $slash + 1);

        return $this->removeDotSegments($prefix . $target);
    }

    /**
     * Убрать сегменты `.` и `..` из пути (алгоритм RFC 3986, §5.2.4).
     *
     * @param string $path исходный путь
     *
     * @return string путь без относительных сегментов
     */
    private function removeDotSegments(string $path): string
    {
        $segments = [];

        foreach (explode('/', $path) as $segment) {
            if ($segment === '..') {
                array_pop($segments);

                continue;
            }

            if ($segment !== '.') {
                $segments[] = $segment;
            }
        }

        $result = implode('/', $segments);

        return $result === '' ? '/' : $result;
    }

    /**
     * Собрать URI обратно в строку.
     *
     * @return string строковое представление URI
     */
    #[\Override]
    public function __toString(): string
    {
        $authority = $this->host;

        if ($this->userInfo !== '') {
            $authority = $this->userInfo . '@' . $authority;
        }

        if ($this->port !== null) {
            $authority .= ':' . $this->port;
        }

        $uri = $this->scheme === '' ? '' : $this->scheme . '://';
        $uri .= $authority . $this->path;

        if ($this->query !== '') {
            $uri .= '?' . $this->query;
        }

        if ($this->fragment !== '') {
            $uri .= '#' . $this->fragment;
        }

        return $uri;
    }

    /**
     * Привести хост к ASCII: IDN-кодирование нужно только для не-ASCII имён.
     *
     * @param string $host хост в нижнем регистре
     *
     * @return string хост в ASCII
     */
    private static function asciiHost(string $host): string
    {
        return preg_match('/[\x80-\xFF]/', $host) === 1 ? Idn::toAscii($host) : $host;
    }
}
