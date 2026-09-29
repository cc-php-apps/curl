<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Retry;

use CloudCastle\Curl\Exception\TimeoutException;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;

/**
 * Политика повторного выполнения запроса.
 *
 * Определяет число повторов, коды ответов, при которых повтор осмыслен
 * (по умолчанию 429 и 5xx), а также реагирование на сетевые сбои и таймауты.
 * Расчёт паузы делегируется {@see Backoff}; при наличии заголовка `Retry-After`
 * он имеет приоритет над расчётной задержкой.
 *
 * @api
 */
final class RetryPolicy
{
    /**
     * @var array<int, true> статусы, при которых выполняется повтор
     */
    private readonly array $retryStatuses;

    /**
     * @param int $maxRetries максимальное число повторов (0 — повторов нет)
     * @param Backoff $backoff расчёт паузы между повторами
     * @param list<int> $retryStatuses HTTP-статусы, при которых повтор осмыслен
     * @param bool $retryOnNetworkError повторять ли при сетевых сбоях
     * @param bool $retryOnTimeout повторять ли при таймаутах
     * @param bool $respectRetryAfter учитывать ли заголовок `Retry-After`
     * @param (\Closure(Request, ?Response, ?\Throwable, int): bool)|null $decider собственное решение о повторе
     *        (запрос, ответ или ошибка, номер попытки); заменяет проверку статусов и типов ошибок
     */
    public function __construct(
        private readonly int $maxRetries = 0,
        private readonly Backoff $backoff = new Backoff(),
        array $retryStatuses = [429, 500, 502, 503, 504],
        private readonly bool $retryOnNetworkError = true,
        private readonly bool $retryOnTimeout = true,
        private readonly bool $respectRetryAfter = true,
        private readonly ?\Closure $decider = null,
    ) {
        $this->retryStatuses = array_fill_keys($retryStatuses, true);
    }

    /**
     * Максимальное число повторов.
     *
     * @return int число повторов
     */
    public function maxRetries(): int
    {
        return $this->maxRetries;
    }

    /**
     * Нужен ли повтор для указанного статуса ответа.
     *
     * @param int $status код ответа
     *
     * @return bool `true`, если статус входит в набор повторяемых
     */
    public function retriesStatus(int $status): bool
    {
        return isset($this->retryStatuses[$status]);
    }

    /**
     * Повторять ли при сетевом сбое.
     *
     * @return bool `true`, если сетевые сбои повторяются
     */
    public function retriesNetworkError(): bool
    {
        return $this->retryOnNetworkError;
    }

    /**
     * Повторять ли при таймауте.
     *
     * @return bool `true`, если таймауты повторяются
     */
    public function retriesTimeout(): bool
    {
        return $this->retryOnTimeout;
    }

    /**
     * Учитывать ли заголовок `Retry-After`.
     *
     * @return bool `true`, если значение `Retry-After` имеет приоритет
     */
    public function respectsRetryAfter(): bool
    {
        return $this->respectRetryAfter;
    }

    /**
     * Нужен ли повтор после завершившейся попытки (без учёта лимита попыток).
     *
     * Если задан собственный решатель — решает он; иначе ответ повторяется по
     * набору статусов, а ошибка — по типу (таймаут или прочий сетевой сбой).
     *
     * @param Request $request запрос
     * @param Response|null $response полученный ответ или `null`
     * @param \Throwable|null $error возникшая ошибка или `null`
     * @param int $attempt номер завершившейся попытки (>= 1)
     *
     * @return bool `true`, если повтор нужен
     */
    public function shouldRetry(Request $request, ?Response $response, ?\Throwable $error, int $attempt): bool
    {
        if ($this->decider instanceof \Closure) {
            return ($this->decider)($request, $response, $error, $attempt);
        }

        if ($response instanceof Response) {
            return $this->retriesStatus($response->status());
        }

        return $error instanceof TimeoutException ? $this->retryOnTimeout : $this->retryOnNetworkError;
    }

    /**
     * Пауза перед повтором указанной попытки.
     *
     * @param int $attempt номер завершившейся попытки (>= 1)
     * @param float $randomFraction доля джиттера [0, 1) для детерминизма в тестах
     *
     * @return float задержка в секундах
     */
    public function delayFor(int $attempt, float $randomFraction = -1.0): float
    {
        return $this->backoff->delayFor($attempt, $randomFraction);
    }
}
