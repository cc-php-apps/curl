<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Middleware;

use CloudCastle\Curl\Contract\MiddlewareInterface;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;

/**
 * Журнал выполненных обменов (история) для отладки, тестов и экспорта в HAR.
 *
 * Хранит запрос, ответ или исключение, момент начала и длительность каждого
 * обмена. Размер журнала ограничен кольцевым буфером (`$limit`), поэтому
 * долгоживущий клиент не накапливает память без предела.
 *
 * @api
 */
final class HistoryMiddleware implements MiddlewareInterface
{
    /**
     * @var list<array{
     *     request: Request,
     *     response: Response|null,
     *     error: \Throwable|null,
     *     started: float,
     *     duration: float
     * }>
     */
    private array $entries = [];

    /**
     * @param int $limit максимум хранимых записей (старые вытесняются)
     * @param (callable(): float)|null $clock источник времени в секундах (для тестов)
     */
    public function __construct(private readonly int $limit = 100, private readonly mixed $clock = null)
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
        $started = $this->now();

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            $this->record($request, null, $e, $started);

            throw $e;
        }

        $this->record($request, $response, null, $started);

        return $response;
    }

    /**
     * Записи журнала от старых к новым.
     *
     * @return list<array{
     *     request: Request,
     *     response: Response|null,
     *     error: \Throwable|null,
     *     started: float,
     *     duration: float
     * }>
     */
    public function entries(): array
    {
        return $this->entries;
    }

    /**
     * Последняя запись журнала.
     *
     * @return array{
     *     request: Request,
     *     response: Response|null,
     *     error: \Throwable|null,
     *     started: float,
     *     duration: float
     * }|null запись или `null`
     */
    public function last(): ?array
    {
        return $this->entries === [] ? null : $this->entries[\count($this->entries) - 1];
    }

    /**
     * Число записей журнала.
     *
     * @return int число записей
     */
    public function count(): int
    {
        return \count($this->entries);
    }

    /**
     * Очистить журнал.
     */
    public function clear(): void
    {
        $this->entries = [];
    }

    /**
     * Добавить запись, вытеснив самую старую при переполнении.
     *
     * @param Request $request запрос
     * @param Response|null $response ответ или `null`
     * @param \Throwable|null $error исключение или `null`
     * @param float $started момент начала обмена
     */
    private function record(Request $request, ?Response $response, ?\Throwable $error, float $started): void
    {
        $this->entries[] = [
            'request' => $request,
            'response' => $response,
            'error' => $error,
            'started' => $started,
            'duration' => $this->now() - $started,
        ];

        if (\count($this->entries) > $this->limit) {
            array_shift($this->entries);
        }
    }

    /**
     * Текущее время в секундах.
     *
     * @return float метка времени
     */
    private function now(): float
    {
        return $this->clock === null ? microtime(true) : ($this->clock)();
    }
}
