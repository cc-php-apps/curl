<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Support;

use CloudCastle\Curl\Contract\MiddlewareInterface;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;

/**
 * Тестовое звено-шпион: считает вызовы и передаёт управление дальше.
 *
 * @internal
 */
final class SpyMiddleware implements MiddlewareInterface
{
    /** Число прохождений через звено. */
    public int $calls = 0;

    /**
     * {@inheritDoc}
     *
     * @param callable(Request): Response $next следующий обработчик конвейера
     */
    #[\Override]
    public function process(Request $request, callable $next): Response
    {
        ++$this->calls;

        return $next($request);
    }
}
