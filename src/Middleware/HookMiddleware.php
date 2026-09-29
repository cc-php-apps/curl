<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Middleware;

use CloudCastle\Curl\Contract\MiddlewareInterface;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;

/**
 * Хуки жизненного цикла запроса: перед отправкой, успех, ошибка, завершение.
 *
 * Хук `before` может вернуть изменённый {@see Request} (например, подписать
 * запрос); остальные хуки только наблюдают. `complete` вызывается всегда —
 * и после успеха, и после ошибки. Исключение пробрасывается дальше без
 * изменений.
 *
 * @api
 */
final class HookMiddleware implements MiddlewareInterface
{
    /** @var (callable(Request): (Request|null))|null */
    private readonly mixed $before;

    /** @var (callable(Request, Response): mixed)|null */
    private readonly mixed $success;

    /** @var (callable(Request, \Throwable): mixed)|null */
    private readonly mixed $error;

    /** @var (callable(Request, ?Response, ?\Throwable): mixed)|null */
    private readonly mixed $complete;

    /**
     * @param (callable(Request): (Request|null))|null $before перед отправкой (может вернуть новый запрос)
     * @param (callable(Request, Response): mixed)|null $success после успешного ответа
     * @param (callable(Request, \Throwable): mixed)|null $error после исключения
     * @param (callable(Request, ?Response, ?\Throwable): mixed)|null $complete после любого исхода
     */
    public function __construct(
        ?callable $before = null,
        ?callable $success = null,
        ?callable $error = null,
        ?callable $complete = null,
    ) {
        $this->before = $before;
        $this->success = $success;
        $this->error = $error;
        $this->complete = $complete;
    }

    /**
     * {@inheritDoc}
     *
     * @param callable(Request): Response $next следующий обработчик конвейера
     */
    #[\Override]
    public function process(Request $request, callable $next): Response
    {
        $request = $this->before === null ? $request : (($this->before)($request) ?? $request);

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            $this->notify($this->error, $request, $e);
            $this->notify($this->complete, $request, null, $e);

            throw $e;
        }

        $this->notify($this->success, $request, $response);
        $this->notify($this->complete, $request, $response, null);

        return $response;
    }

    /**
     * Вызвать хук, если он задан.
     *
     * @param callable|null $hook хук или `null`
     * @param mixed ...$arguments аргументы хука
     */
    private function notify(?callable $hook, mixed ...$arguments): void
    {
        if ($hook !== null) {
            $hook(...$arguments);
        }
    }
}
