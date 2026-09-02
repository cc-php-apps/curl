<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

/**
 * Учётные данные аутентификации запроса.
 *
 * Basic, Digest и NTLM выполняются средствами cURL (`CURLOPT_USERPWD` +
 * `CURLOPT_HTTPAUTH`); Bearer добавляется заголовком `Authorization`. Значения
 * помечаются как секреты и маскируются в диагностике
 * ({@see \CloudCastle\Curl\Security\Redactor}).
 *
 * @api
 */
final class Auth
{
    /**
     * @param int|null $curlMethod метод cURL (`CURLAUTH_*`) или `null` для Bearer
     * @param string|null $credentials строка `user:pass` для cURL или `null`
     * @param string|null $headerValue значение заголовка `Authorization` или `null`
     * @param string $secret секретная часть для маскирования (пароль или токен)
     */
    private function __construct(
        private readonly ?int $curlMethod,
        private readonly ?string $credentials,
        private readonly ?string $headerValue,
        private readonly string $secret,
    ) {
    }

    /**
     * Basic-аутентификация (RFC 7617).
     *
     * @param string $username имя пользователя
     * @param string $password пароль
     *
     * @return self учётные данные Basic
     */
    public static function basic(string $username, string $password): self
    {
        return new self(CURLAUTH_BASIC, $username . ':' . $password, null, $password);
    }

    /**
     * Digest-аутентификация (RFC 7616).
     *
     * @param string $username имя пользователя
     * @param string $password пароль
     *
     * @return self учётные данные Digest
     */
    public static function digest(string $username, string $password): self
    {
        return new self(CURLAUTH_DIGEST, $username . ':' . $password, null, $password);
    }

    /**
     * NTLM-аутентификация.
     *
     * @param string $username имя пользователя
     * @param string $password пароль
     *
     * @return self учётные данные NTLM
     */
    public static function ntlm(string $username, string $password): self
    {
        return new self(CURLAUTH_NTLM, $username . ':' . $password, null, $password);
    }

    /**
     * Bearer-аутентификация по токену (RFC 6750).
     *
     * @param string $token токен доступа
     *
     * @return self учётные данные Bearer
     */
    public static function bearer(string $token): self
    {
        return new self(null, null, 'Bearer ' . $token, $token);
    }

    /**
     * Метод аутентификации cURL (`CURLAUTH_*`).
     *
     * @return int|null метод или `null` для Bearer
     */
    public function curlMethod(): ?int
    {
        return $this->curlMethod;
    }

    /**
     * Строка учётных данных cURL (`user:pass`).
     *
     * @return string|null строка или `null` для Bearer
     */
    public function credentials(): ?string
    {
        return $this->credentials;
    }

    /**
     * Значение заголовка `Authorization`.
     *
     * @return string|null значение или `null` для методов на стороне cURL
     */
    public function headerValue(): ?string
    {
        return $this->headerValue;
    }

    /**
     * Секретная часть для маскирования в диагностике.
     *
     * @return string секрет (пароль или токен)
     */
    public function secret(): string
    {
        return $this->secret;
    }
}
