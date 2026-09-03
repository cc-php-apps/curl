<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

use CloudCastle\Curl\Contract\HandlerInterface;
use CloudCastle\Curl\Contract\MiddlewareInterface;

/**
 * Неизменяемый конвейер middleware вокруг обработчика.
 *
 * Собирает из звеньев и обработчика единую функцию `callable(Request): Response`.
 * Первое добавленное звено — внешнее: оно получает управление первым и отдаёт
 * ответ последним. Каждый повтор и каждый хоп перенаправления повторно проходят
 * весь конвейер, поэтому проверки и cookie применяются на любом шаге.
 *
 * @api
 */
final class MiddlewareStack
{
    /**
     * @var array<array-key, MiddlewareInterface> звенья от внешнего к внутреннему
     */
    private readonly array $middleware;

    /**
     * @param MiddlewareInterface ...$middleware звенья от внешнего к внутреннему
     */
    public function __construct(MiddlewareInterface ...$middleware)
    {
        $this->middleware = $middleware;
    }

    /**
     * Копия конвейера с добавленным внутренним звеном.
     *
     * @param MiddlewareInterface $middleware добавляемое звено
     *
     * @return self новый конвейер
     */
    public function push(MiddlewareInterface $middleware): self
    {
        return new self(...$this->middleware, ...[$middleware]);
    }

    /**
     * Собрать конвейер в вызываемую функцию вокруг обработчика.
     *
     * @param HandlerInterface $handler завершающий обработчик
     *
     * @return \Closure(Request): Response собранный конвейер
     */
    public function resolve(HandlerInterface $handler): \Closure
    {
        $next = static fn (Request $request): Response => $handler->handle($request);

        foreach (array_reverse($this->middleware) as $middleware) {
            $current = $next;
            $next = static fn (Request $request): Response => $middleware->process($request, $current);
        }

        return $next;
    }
}
