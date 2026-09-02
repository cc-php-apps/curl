<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Middleware;

use CloudCastle\Curl\Contract\MiddlewareInterface;
use CloudCastle\Curl\Cookie\CookieJar;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;

/**
 * Применение и сбор cookie между запросами.
 *
 * Перед отправкой добавляет к запросу применимые cookie из хранилища, после
 * ответа сохраняет пришедшие `Set-Cookie`. Так как звено находится внутри
 * перенаправлений, cookie корректно переносятся по цепочке хопов.
 *
 * @api
 */
final class CookieMiddleware implements MiddlewareInterface
{
    /**
     * @param CookieJar $jar хранилище cookie
     */
    public function __construct(private readonly CookieJar $jar = new CookieJar())
    {
    }

    /**
     * Хранилище cookie.
     *
     * @return CookieJar хранилище
     */
    public function jar(): CookieJar
    {
        return $this->jar;
    }

    /**
     * {@inheritDoc}
     *
     * @param callable(Request): Response $next следующий обработчик конвейера
     */
    #[\Override]
    public function process(Request $request, callable $next): Response
    {
        $header = $this->jar->cookieHeader($request->uri());

        if ($header !== '' && !$request->headers()->has('Cookie')) {
            $request = $request->withHeaders($request->headers()->with('Cookie', $header));
        }

        $response = $next($request);

        if ($response->headers()->has('Set-Cookie')) {
            $this->jar->setFromResponse($request->uri(), $response->headers());
        }

        return $response;
    }
}
