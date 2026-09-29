<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Middleware;

use CloudCastle\Curl\Contract\MiddlewareInterface;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;

/**
 * Аутентификация WS-Security UsernameToken (заголовок `X-WSSE`).
 *
 * На каждый запрос генерирует одноразовый nonce из CSPRNG и метку времени,
 * вычисляет `PasswordDigest = base64(sha1(nonce + created + password))` и
 * добавляет заголовки `Authorization: WSSE profile="UsernameToken"` и
 * `X-WSSE`. Пароль по сети не передаётся.
 *
 * @api
 */
final class WsseAuthMiddleware implements MiddlewareInterface
{
    /** @var callable(): string */
    private readonly mixed $nonce;

    /** @var callable(): string */
    private readonly mixed $clock;

    /**
     * @param string $username имя пользователя
     * @param string $password пароль
     * @param (callable(): string)|null $nonce источник nonce (для тестов; по умолчанию 16 байт CSPRNG)
     * @param (callable(): string)|null $clock метка времени ISO 8601 (для тестов)
     */
    public function __construct(
        private readonly string $username,
        #[\SensitiveParameter]
        private readonly string $password,
        ?callable $nonce = null,
        ?callable $clock = null,
    ) {
        $this->nonce = $nonce ?? static fn (): string => random_bytes(16);
        $this->clock = $clock ?? static fn (): string => gmdate('Y-m-d\TH:i:s\Z');
    }

    /**
     * {@inheritDoc}
     *
     * @param callable(Request): Response $next следующий обработчик конвейера
     */
    #[\Override]
    public function process(Request $request, callable $next): Response
    {
        $nonce = ($this->nonce)();
        $created = ($this->clock)();
        $digest = base64_encode(sha1($nonce . $created . $this->password, true));
        $token = sprintf(
            'UsernameToken Username="%s", PasswordDigest="%s", Nonce="%s", Created="%s"',
            $this->username,
            $digest,
            base64_encode($nonce),
            $created,
        );
        $headers = $request->headers()
            ->with('Authorization', 'WSSE profile="UsernameToken"')
            ->with('X-WSSE', $token);

        return $next($request->withHeaders($headers));
    }
}
