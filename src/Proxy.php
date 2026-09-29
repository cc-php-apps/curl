<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

/**
 * Настройки прокси-сервера для запроса.
 *
 * Поддерживает HTTP- и SOCKS-прокси с необязательной аутентификацией и
 * туннелированием (`CONNECT`). Тип задаётся константой cURL `CURLPROXY_*`.
 *
 * @api
 */
final class Proxy
{
    /**
     * @param string $url адрес прокси (`host:port` или `scheme://host:port`)
     * @param int|null $type тип прокси (`CURLPROXY_*`) или `null` для авто
     * @param string|null $username имя пользователя для аутентификации на прокси
     * @param string|null $password пароль для аутентификации на прокси
     * @param bool $tunnel использовать ли туннелирование через `CONNECT`
     * @param string|null $noProxy хосты в обход прокси через запятую (`CURLOPT_NOPROXY`) или `null`
     */
    public function __construct(
        private readonly string $url,
        private readonly ?int $type = null,
        private readonly ?string $username = null,
        private readonly ?string $password = null,
        private readonly bool $tunnel = false,
        private readonly ?string $noProxy = null,
    ) {
    }

    /**
     * Создать настройки SOCKS5-прокси с разрешением имён на стороне прокси.
     *
     * @param string $url адрес прокси (`host:port`)
     * @param string|null $username имя пользователя
     * @param string|null $password пароль
     *
     * @return self настройки SOCKS5-прокси
     */
    public static function socks5(string $url, ?string $username = null, ?string $password = null): self
    {
        return new self($url, CURLPROXY_SOCKS5_HOSTNAME, $username, $password);
    }

    /**
     * Адрес прокси.
     *
     * @return string адрес прокси
     */
    public function url(): string
    {
        return $this->url;
    }

    /**
     * Тип прокси (`CURLPROXY_*`).
     *
     * @return int|null тип или `null`
     */
    public function type(): ?int
    {
        return $this->type;
    }

    /**
     * Учётные данные прокси в формате `user:pass`, если заданы.
     *
     * @return string|null строка учётных данных или `null`
     */
    public function credentials(): ?string
    {
        if ($this->username === null) {
            return null;
        }

        return $this->username . ':' . ($this->password ?? '');
    }

    /**
     * Использовать ли туннелирование через `CONNECT`.
     *
     * @return bool `true`, если туннелирование включено
     */
    public function tunnels(): bool
    {
        return $this->tunnel;
    }

    /**
     * Хосты, к которым подключение идёт в обход прокси.
     *
     * @return string|null список через запятую (`*` — все) или `null`
     */
    public function noProxy(): ?string
    {
        return $this->noProxy;
    }
}
