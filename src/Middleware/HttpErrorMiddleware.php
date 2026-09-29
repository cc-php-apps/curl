<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Middleware;

use CloudCastle\Curl\Contract\MiddlewareInterface;
use CloudCastle\Curl\Exception\HttpStatusException;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;

/**
 * Превращение ответов с кодом ошибки (4xx/5xx) в исключения.
 *
 * Аналог опции `http_errors` Guzzle: вместо проверки статуса после каждого
 * запроса ошибочный ответ сразу выбрасывает {@see HttpStatusException}, в
 * котором доступен сам ответ. Располагайте звено снаружи повторов, чтобы
 * повторяемые статусы (503, 429) успели отработать.
 *
 * @api
 */
final class HttpErrorMiddleware implements MiddlewareInterface
{
    /**
     * {@inheritDoc}
     *
     * @param callable(Request): Response $next следующий обработчик конвейера
     *
     * @throws HttpStatusException для кодов 400 и выше
     */
    #[\Override]
    public function process(Request $request, callable $next): Response
    {
        return $next($request)->throwIfError();
    }
}
