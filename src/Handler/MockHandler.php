<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Handler;

use CloudCastle\Curl\Contract\HandlerInterface;
use CloudCastle\Curl\Exception\CurlException;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;

/**
 * Обработчик-заглушка для тестов без обращения к сети.
 *
 * Возвращает заранее заданные ответы из очереди по одному на запрос; элемент
 * очереди может быть исключением (тогда оно выбрасывается) или обработчиком
 * `callable(Request): Response` (для проверки самого запроса). Все полученные
 * запросы сохраняются — их можно проверить в утверждениях теста.
 *
 * @api
 */
final class MockHandler implements HandlerInterface
{
    /**
     * @var list<Response|\Throwable|callable(Request): Response> очередь заготовленных исходов
     */
    private array $queue = [];

    /**
     * @var list<Request> полученные запросы в порядке поступления
     */
    private array $received = [];

    /**
     * @param iterable<Response|\Throwable|callable(Request): Response> $queue заготовленные исходы
     */
    public function __construct(iterable $queue = [])
    {
        foreach ($queue as $outcome) {
            $this->queue[] = $outcome;
        }
    }

    /**
     * Добавить исходы в конец очереди.
     *
     * @param Response|\Throwable|callable(Request): Response ...$outcomes заготовленные исходы
     *
     * @return self этот же обработчик (для цепочек)
     */
    public function append(Response|\Throwable|callable ...$outcomes): self
    {
        foreach ($outcomes as $outcome) {
            $this->queue[] = $outcome;
        }

        return $this;
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function handle(Request $request): Response
    {
        $this->received[] = $request;

        $outcome = array_shift($this->queue);

        if ($outcome === null) {
            throw new CurlException('Очередь MockHandler пуста: нет заготовленного ответа.');
        }

        if ($outcome instanceof \Throwable) {
            throw $outcome;
        }

        if ($outcome instanceof Response) {
            return $outcome;
        }

        return $outcome($request);
    }

    /**
     * Полученные запросы.
     *
     * @return list<Request> запросы в порядке поступления
     */
    public function received(): array
    {
        return $this->received;
    }

    /**
     * Последний полученный запрос.
     *
     * @return Request|null последний запрос или `null`, если запросов не было
     */
    public function lastRequest(): ?Request
    {
        return $this->received === [] ? null : $this->received[array_key_last($this->received)];
    }

    /**
     * Число оставшихся в очереди исходов.
     *
     * @return int количество непрочитанных исходов
     */
    public function remaining(): int
    {
        return \count($this->queue);
    }
}
