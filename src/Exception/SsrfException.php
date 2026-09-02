<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Exception;

/**
 * Запрос заблокирован защитой от SSRF.
 *
 * Возникает, когда хост разрешается в приватный или зарезервированный адрес,
 * а обращения во внутреннюю сеть не разрешены явно.
 *
 * @api
 */
final class SsrfException extends RequestException
{
    /**
     * Хост ведёт во внутреннюю сеть.
     *
     * @param string $host заблокированный хост
     * @param string $address разрешённый приватный адрес
     *
     * @return self исключение с описанием
     */
    public static function blocked(string $host, string $address): self
    {
        return new self(sprintf(
            'Запрос к "%s" заблокирован защитой от SSRF: адрес %s во внутренней сети.',
            $host,
            $address,
        ));
    }

    /**
     * Хост не удалось разрешить в IP-адрес.
     *
     * @param string $host неразрешимый хост
     *
     * @return self исключение с описанием
     */
    public static function unresolvable(string $host): self
    {
        return new self(sprintf(
            'Запрос к "%s" заблокирован: хост не разрешается в IP-адрес.',
            $host,
        ));
    }
}
