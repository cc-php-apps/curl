<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

/**
 * Настройки TLS для запроса.
 *
 * Управляет проверкой сертификата сервера, доверенным набором корневых
 * сертификатов (CA), клиентским сертификатом для взаимного TLS (mTLS) и
 * пиннингом открытого ключа. По умолчанию проверка включена — небезопасное
 * отключение делается явным вызовом {@see Tls::insecure()}.
 *
 * @api
 */
final class Tls
{
    /**
     * @param bool $verifyPeer проверять ли сертификат сервера
     * @param bool $verifyHost сверять ли имя хоста с сертификатом
     * @param string|null $caBundle путь к файлу набора CA (`CURLOPT_CAINFO`)
     * @param string|null $caPath путь к каталогу набора CA (`CURLOPT_CAPATH`)
     * @param string|null $clientCert путь к клиентскому сертификату (mTLS)
     * @param string|null $clientKey путь к приватному ключу клиента (mTLS)
     * @param string|null $clientKeyPassword пароль приватного ключа клиента
     * @param string|null $pinnedPublicKey ожидаемый отпечаток открытого ключа (`sha256//...`)
     * @param int|null $sslVersion версия TLS (`CURL_SSLVERSION_*`) или `null` для авто
     */
    public function __construct(
        private readonly bool $verifyPeer = true,
        private readonly bool $verifyHost = true,
        private readonly ?string $caBundle = null,
        private readonly ?string $caPath = null,
        private readonly ?string $clientCert = null,
        private readonly ?string $clientKey = null,
        private readonly ?string $clientKeyPassword = null,
        private readonly ?string $pinnedPublicKey = null,
        private readonly ?int $sslVersion = null,
    ) {
    }

    /**
     * Небезопасные настройки: проверка сертификата отключена.
     *
     * Использовать только в доверенном окружении (например, локальные тесты).
     *
     * @return self настройки без проверки TLS
     */
    public static function insecure(): self
    {
        return new self(verifyPeer: false, verifyHost: false);
    }

    /**
     * Проверяется ли сертификат сервера.
     *
     * @return bool `true`, если проверка включена
     */
    public function verifiesPeer(): bool
    {
        return $this->verifyPeer;
    }

    /**
     * Сверяется ли имя хоста с сертификатом.
     *
     * @return bool `true`, если сверка включена
     */
    public function verifiesHost(): bool
    {
        return $this->verifyHost;
    }

    /**
     * Путь к файлу набора CA.
     *
     * @return string|null путь или `null`
     */
    public function caBundle(): ?string
    {
        return $this->caBundle;
    }

    /**
     * Путь к каталогу набора CA.
     *
     * @return string|null путь или `null`
     */
    public function caPath(): ?string
    {
        return $this->caPath;
    }

    /**
     * Путь к клиентскому сертификату.
     *
     * @return string|null путь или `null`
     */
    public function clientCert(): ?string
    {
        return $this->clientCert;
    }

    /**
     * Путь к приватному ключу клиента.
     *
     * @return string|null путь или `null`
     */
    public function clientKey(): ?string
    {
        return $this->clientKey;
    }

    /**
     * Пароль приватного ключа клиента.
     *
     * @return string|null пароль или `null`
     */
    public function clientKeyPassword(): ?string
    {
        return $this->clientKeyPassword;
    }

    /**
     * Ожидаемый отпечаток открытого ключа (пиннинг).
     *
     * @return string|null отпечаток или `null`
     */
    public function pinnedPublicKey(): ?string
    {
        return $this->pinnedPublicKey;
    }

    /**
     * Версия TLS (`CURL_SSLVERSION_*`).
     *
     * @return int|null версия или `null` для авто
     */
    public function sslVersion(): ?int
    {
        return $this->sslVersion;
    }
}
