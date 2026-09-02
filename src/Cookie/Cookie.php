<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Cookie;

use CloudCastle\Curl\Uri;

/**
 * Отдельная HTTP-cookie (RFC 6265).
 *
 * Неизменяемый носитель имени, значения и атрибутов области действия (домен,
 * путь, срок жизни, флаги `Secure`/`HttpOnly`/host-only). Умеет проверять свою
 * применимость к адресу и срок годности.
 *
 * @api
 */
final class Cookie
{
    /**
     * @param string $name имя cookie
     * @param string $value значение cookie
     * @param string $domain домен области действия (без ведущей точки)
     * @param string $path путь области действия
     * @param int|null $expires метка времени истечения (Unix) или `null` для сессионной
     * @param bool $secure требуется ли защищённое соединение
     * @param bool $httpOnly недоступна ли cookie из скриптов (информативно)
     * @param bool $hostOnly применима ли только к точному хосту
     */
    public function __construct(
        private readonly string $name,
        private readonly string $value,
        private readonly string $domain,
        private readonly string $path = '/',
        private readonly ?int $expires = null,
        private readonly bool $secure = false,
        private readonly bool $httpOnly = false,
        private readonly bool $hostOnly = false,
    ) {
    }

    /**
     * Имя cookie.
     *
     * @return string имя
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * Значение cookie.
     *
     * @return string значение
     */
    public function value(): string
    {
        return $this->value;
    }

    /**
     * Домен области действия.
     *
     * @return string домен
     */
    public function domain(): string
    {
        return $this->domain;
    }

    /**
     * Путь области действия.
     *
     * @return string путь
     */
    public function path(): string
    {
        return $this->path;
    }

    /**
     * Метка времени истечения.
     *
     * @return int|null Unix-время или `null` для сессионной cookie
     */
    public function expires(): ?int
    {
        return $this->expires;
    }

    /**
     * Уникальный ключ хранения (домен + путь + имя).
     *
     * @return string ключ
     */
    public function storageKey(): string
    {
        return $this->domain . ';' . $this->path . ';' . $this->name;
    }

    /**
     * Истекла ли cookie к указанному моменту.
     *
     * @param int $now текущее Unix-время
     *
     * @return bool `true`, если cookie просрочена
     */
    public function isExpired(int $now): bool
    {
        return $this->expires !== null && $this->expires <= $now;
    }

    /**
     * Является ли cookie сессионной (без срока жизни).
     *
     * @return bool `true`, если срок жизни не задан
     */
    public function isSession(): bool
    {
        return $this->expires === null;
    }

    /**
     * Применима ли cookie к указанному адресу.
     *
     * @param Uri $uri адрес запроса
     * @param int $now текущее Unix-время
     *
     * @return bool `true`, если cookie нужно отправить
     */
    public function matches(Uri $uri, int $now): bool
    {
        if ($this->isExpired($now)) {
            return false;
        }

        if ($this->secure && $uri->scheme() !== 'https') {
            return false;
        }

        return $this->domainMatches($uri->host()) && $this->pathMatches($uri->path());
    }

    /**
     * Представление cookie для заголовка `Cookie` (`name=value`).
     *
     * @return string пара «имя=значение»
     */
    public function toHeaderPair(): string
    {
        return $this->name . '=' . $this->value;
    }

    /**
     * Сериализовать cookie в массив (для сохранения в файл).
     *
     * @return array{
     *     name: string,
     *     value: string,
     *     domain: string,
     *     path: string,
     *     expires: int|null,
     *     secure: bool,
     *     httpOnly: bool,
     *     hostOnly: bool
     * } представление cookie
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'value' => $this->value,
            'domain' => $this->domain,
            'path' => $this->path,
            'expires' => $this->expires,
            'secure' => $this->secure,
            'httpOnly' => $this->httpOnly,
            'hostOnly' => $this->hostOnly,
        ];
    }

    /**
     * Восстановить cookie из массива.
     *
     * @param array{
     *     name: string,
     *     value: string,
     *     domain: string,
     *     path: string,
     *     expires: int|null,
     *     secure: bool,
     *     httpOnly: bool,
     *     hostOnly: bool
     * } $data представление cookie
     *
     * @return self восстановленная cookie
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['name'],
            $data['value'],
            $data['domain'],
            $data['path'],
            $data['expires'],
            $data['secure'],
            $data['httpOnly'],
            $data['hostOnly'],
        );
    }

    /**
     * Совпадает ли домен cookie с хостом запроса.
     *
     * @param string $host хост запроса
     *
     * @return bool `true`, если домен применим
     */
    private function domainMatches(string $host): bool
    {
        if ($this->hostOnly) {
            return $host === $this->domain;
        }

        return $host === $this->domain || str_ends_with($host, '.' . $this->domain);
    }

    /**
     * Совпадает ли путь cookie с путём запроса.
     *
     * @param string $requestPath путь запроса
     *
     * @return bool `true`, если путь применим
     */
    private function pathMatches(string $requestPath): bool
    {
        $path = $requestPath === '' ? '/' : $requestPath;

        if ($path === $this->path) {
            return true;
        }

        if (!str_starts_with($path, $this->path)) {
            return false;
        }

        return str_ends_with($this->path, '/') || str_starts_with(substr($path, strlen($this->path)), '/');
    }
}
