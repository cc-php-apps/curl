<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Middleware;

use CloudCastle\Curl\Contract\MiddlewareInterface;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;

/**
 * Настройки по областям адресов (scoping).
 *
 * Сопоставляет адрес запроса с регулярными выражениями и применяет
 * преобразование первой совпавшей области: например, добавляет токен только
 * для `https://api.github.com/`, не раскрывая его другим хостам. Если ни одна
 * область не совпала, запрос уходит без изменений.
 *
 * @api
 */
final class ScopingMiddleware implements MiddlewareInterface
{
    /**
     * @param array<non-empty-string, callable(Request): Request> $scopes «регулярное выражение → преобразование»
     */
    public function __construct(private readonly array $scopes)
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
        $url = (string) $request->uri();

        foreach ($this->scopes as $pattern => $transform) {
            if (preg_match($pattern, $url) === 1) {
                return $next($transform($request));
            }
        }

        return $next($request);
    }
}
