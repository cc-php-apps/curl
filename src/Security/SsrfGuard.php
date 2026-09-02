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
     * Проверить, допустим ли URI.
     *
     * @param Uri $uri проверяемый адрес
     * @param bool $allowPrivateNetwork разрешены ли приватные адреса
     *
     * @throws RequestException если хост отсутствует или схема запрещена
     * @throws SsrfException если хост ведёт во внутреннюю сеть
     */
    public function assertAllowed(Uri $uri, bool $allowPrivateNetwork): void
    {
        $host = $uri->host();

        if ($host === '') {
            throw RequestException::missingHost((string) $uri);
        }

        if (($this->allowedSchemes[$uri->scheme()] ?? false) === false) {
            throw RequestException::disallowedScheme($uri->scheme(), $this->allowedSchemes());
        }

        if ($allowPrivateNetwork) {
            return;
        }

        $addresses = $this->resolve($host);

        if ($addresses === []) {
            throw SsrfException::unresolvable($host);
        }

        foreach ($addresses as $address) {
            if ($this->isPrivate($address)) {
                throw SsrfException::blocked($host, $address);
            }
        }
    }

    /**
     * Разрешить хост в список IP-адресов.
     *
     * @param string $host хост или IP-литерал
     *
     * @return list<string> IP-адреса (для литерала — он сам)
     */
    private function resolve(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return [$host];
        }

        $addresses = gethostbynamel($host);

        return $addresses === false ? [] : $addresses;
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
