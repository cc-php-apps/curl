<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Exception;

/**
 * Превышено число разрешённых перенаправлений.
 *
 * Возникает, когда цепочка ответов 3xx длиннее лимита `maxRedirects`.
 *
 * @api
 */
final class TooManyRedirectsException extends CurlException
{
    /**
     * Превышен лимит перенаправлений.
     *
     * @param int $limit максимально допустимое число перенаправлений
     * @param string $safeUrl последний URL без учётных данных
     *
     * @return self исключение с описанием
     */
    public static function limitReached(int $limit, string $safeUrl): self
    {
        return new self(sprintf(
            'Превышен лимит перенаправлений (%d) при обращении к %s.',
            $limit,
            $safeUrl,
        ));
    }
}
