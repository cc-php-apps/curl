<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Middleware;

use CloudCastle\Curl\Contract\MiddlewareInterface;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Security\SsrfGuard;

/**
 * Проверка запроса защитой от SSRF перед отправкой.
 *
 * Пропускает запрос дальше только если его адрес прошёл проверку схемы и
 * приватных диапазонов. Поскольку звено находится внутри перенаправлений,
 * проверка выполняется заново на каждом хопе — редирект во внутреннюю сеть
 * будет заблокирован.
 *
 * @api
 */
final class SsrfMiddleware implements MiddlewareInterface
{
    /**
     * @param SsrfGuard $guard защита от SSRF
     */
    public function __construct(private readonly SsrfGuard $guard = new SsrfGuard())
    {
    }

    /**
     * {@inheritDoc}
     *
     * @param callable(Request): Response $next следующий обработчик конвейера
     */
    #[\Override]
    public function process(Request $request, callable $next): Response
    {
        $options = $request->options();

        if ($options->ssrfProtection()) {
            $uri = $request->uri();
            $addresses = $this->guard->assertAllowed($uri, $options->allowsPrivateNetwork());

            if ($addresses !== null) {
                $entry = $uri->host() . ':' . $uri->effectivePort() . ':' . implode(',', $addresses);
                $request = $request->withOptions($options->with(resolve: [$entry]));
            }
        }

        return $next($request);
    }
}
