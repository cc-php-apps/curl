<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Middleware;

use CloudCastle\Curl\Contract\MiddlewareInterface;
use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;

/**
 * Повтор запроса согласно политике {@see \CloudCastle\Curl\Retry\RetryPolicy}.
 *
 * Повторяет запрос при сетевых сбоях, таймаутах и заданных кодах ответа (по
 * умолчанию 429 и 5xx). Пауза берётся из экспоненциального backoff, а при
 * наличии заголовка `Retry-After` — из него. Функции задержки и случайного
 * джиттера инъектируются, что делает поведение детерминированным в тестах.
 *
 * @api
 */
final class RetryMiddleware implements MiddlewareInterface
{
    /** @var callable(float): void функция паузы */
    private $sleeper;

    /** @var (callable(): float)|null источник доли джиттера */
    private $random;

    /**
     * @param (callable(float): void)|null $sleeper функция паузы в секундах (по умолчанию `usleep`)
     * @param (callable(): float)|null $random источник доли джиттера [0, 1) (по умолчанию случайный)
     */
    public function __construct(?callable $sleeper = null, ?callable $random = null)
    {
        $this->sleeper = $sleeper ?? static function (float $seconds): void {
            usleep((int) round($seconds * 1_000_000.0));
        };
        $this->random = $random;
    }

    /**
     * {@inheritDoc}
     *
     * @param callable(Request): Response $next следующий обработчик конвейера
     */
    #[\Override]
    public function process(Request $request, callable $next): Response
    {
        $policy = $request->options()->retry();
        $attempt = 0;

        while (true) {
            ++$attempt;

            try {
                $response = $next($request);

                if ($attempt > $policy->maxRetries() || !$policy->retriesStatus($response->status())) {
                    return $response;
                }

                $delay = $this->statusDelay($request, $response, $attempt);
            } catch (NetworkException $e) {
                if (!$this->retriesError($request, $e, $attempt)) {
                    throw $e;
                }

                $delay = $this->backoffDelay($request, $attempt);
            }

            ($this->sleeper)($delay);
        }
    }

    /**
     * Нужно ли повторять после сетевой ошибки.
     *
     * @param Request $request запрос
     * @param NetworkException $error сетевая ошибка
     * @param int $attempt номер завершившейся попытки
     *
     * @return bool `true`, если повтор допустим
     */
    private function retriesError(Request $request, NetworkException $error, int $attempt): bool
    {
        $policy = $request->options()->retry();

        if ($attempt > $policy->maxRetries()) {
            return false;
        }

        $isTimeout = $error instanceof \CloudCastle\Curl\Exception\TimeoutException;

        return $isTimeout ? $policy->retriesTimeout() : $policy->retriesNetworkError();
    }

    /**
     * Задержка перед повтором по статусу ответа (учитывает `Retry-After`).
     *
     * @param Request $request запрос
     * @param Response $response полученный ответ
     * @param int $attempt номер завершившейся попытки
     *
     * @return float задержка в секундах
     */
    private function statusDelay(Request $request, Response $response, int $attempt): float
    {
        $policy = $request->options()->retry();
        $retryAfter = $policy->respectsRetryAfter() ? $this->retryAfter($response) : null;

        return $retryAfter ?? $policy->delayFor($attempt, $this->jitterFraction());
    }

    /**
     * Задержка перед повтором после сетевой ошибки (экспоненциальный backoff).
     *
     * @param Request $request запрос
     * @param int $attempt номер завершившейся попытки
     *
     * @return float задержка в секундах
     */
    private function backoffDelay(Request $request, int $attempt): float
    {
        return $request->options()->retry()->delayFor($attempt, $this->jitterFraction());
    }

    /**
     * Извлечь задержку из заголовка `Retry-After`.
     *
     * @param Response $response ответ
     *
     * @return float|null задержка в секундах или `null`, если заголовок отсутствует или некорректен
     */
    private function retryAfter(Response $response): ?float
    {
        $value = $response->header('Retry-After');

        if ($value === '') {
            return null;
        }

        if (ctype_digit($value)) {
            return (float) $value;
        }

        $timestamp = strtotime($value);

        if ($timestamp === false) {
            return null;
        }

        return max(0.0, $timestamp - time());
    }

    /**
     * Долю джиттера из инъектированного источника или маркер случайного значения.
     *
     * @return float доля [0, 1) либо -1.0, если джиттер задаёт сама политика
     */
    private function jitterFraction(): float
    {
        return $this->random === null ? -1.0 : ($this->random)();
    }
}
