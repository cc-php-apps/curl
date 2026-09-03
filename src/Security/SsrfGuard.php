<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Security;

use CloudCastle\Curl\Exception\RequestException;
use CloudCastle\Curl\Exception\SsrfException;
use CloudCastle\Curl\Uri;

/**
 * Защита от подделки запросов на стороне сервера (SSRF).
 *
 * Проверяет схему URI по списку разрешённых и — если обращения во внутреннюю
 * сеть не разрешены — блокирует хосты, разрешающиеся в приватные или
 * зарезервированные адреса (localhost, `10/8`, `192.168/16`, link-local и т. п.).
 * Проверка выполняется отдельно на каждом хопе перенаправления.
 *
 * Функция `gethostbynamel` вызывается без указания пространства имён, что
 * позволяет подменять разрешение имён в тестах.
 *
 * @api
 */
final class SsrfGuard
{
    /**
     * @var array<string, true> разрешённые схемы URI
     */
    private readonly array $allowedSchemes;

    /**
     * @param list<string> $allowedSchemes разрешённые схемы (по умолчанию `http`, `https`)
     */
    public function __construct(array $allowedSchemes = ['http', 'https'])
    {
        $map = [];

        foreach ($allowedSchemes as $scheme) {
            $map[strtolower($scheme)] = true;
        }

        $this->allowedSchemes = $map;
    }

    /**
     * Список разрешённых схем.
     *
     * @return list<string> схемы в нижнем регистре
     */
    public function allowedSchemes(): array
    {
        return array_keys($this->allowedSchemes);
    }

    /**
     * Проверить, допустим ли URI, и вернуть проверенные адреса.
     *
     * Для доменного имени возвращает разрешённые и проверенные IP-адреса — их
     * следует зафиксировать в соединении (`CURLOPT_RESOLVE`), чтобы cURL не
     * разрешал имя повторно и подключался ровно к проверенному адресу (это
     * закрывает окно подмены DNS между проверкой и подключением). Для IP-литерала
     * и при разрешённой приватной сети возвращает `null` — фиксировать нечего.
     *
     * @param Uri $uri проверяемый адрес
     * @param bool $allowPrivateNetwork разрешены ли приватные адреса
     *
     * @return list<string>|null проверенные IP для фиксации или `null`
     *
     * @throws RequestException если хост отсутствует или схема запрещена
     * @throws SsrfException если хост ведёт во внутреннюю сеть
     */
    public function assertAllowed(Uri $uri, bool $allowPrivateNetwork): ?array
    {
        $host = $uri->host();

        if ($host === '') {
            throw RequestException::missingHost((string) $uri);
        }

        if (($this->allowedSchemes[$uri->scheme()] ?? false) === false) {
            throw RequestException::disallowedScheme($uri->scheme(), $this->allowedSchemes());
        }

        if ($allowPrivateNetwork) {
            return null;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            if ($this->isPrivate($host)) {
                throw SsrfException::blocked($host, $host);
            }

            return null;
        }

        return $this->resolveAndCheck($host);
    }

    /**
     * Разрешить доменное имя и убедиться, что все адреса публичны.
     *
     * @param string $host доменное имя
     *
     * @return list<string> проверенные публичные IP-адреса
     *
     * @throws SsrfException если имя не разрешается или ведёт во внутреннюю сеть
     */
    private function resolveAndCheck(string $host): array
    {
        $addresses = gethostbynamel($host);

        if ($addresses === false || $addresses === []) {
            throw SsrfException::unresolvable($host);
        }

        foreach ($addresses as $address) {
            if ($this->isPrivate($address)) {
                throw SsrfException::blocked($host, $address);
            }
        }

        return $addresses;
    }

    /**
     * Является ли адрес приватным или зарезервированным.
     *
     * @param string $address IP-адрес
     *
     * @return bool `true`, если адрес во внутренней сети
     */
    private function isPrivate(string $address): bool
    {
        return filter_var(
            $address,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
        ) === false;
    }
}
