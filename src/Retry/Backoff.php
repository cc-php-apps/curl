<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Retry;

/**
 * Экспоненциальная задержка между повторами с необязательным джиттером.
 *
 * Задержка для попытки `n` (начиная с 1) равна
 * `min(maxDelay, baseDelay * multiplier^(n-1))`, к которой при включённом
 * джиттере добавляется случайная доля до 100 % — это размывает синхронные
 * повторы множества клиентов («громовое стадо»).
 *
 * @api
 */
final class Backoff
{
    /**
     * @param float $baseDelay базовая задержка первой попытки в секундах
     * @param float $multiplier множитель роста задержки
     * @param float $maxDelay верхний предел задержки в секундах
     * @param bool $jitter добавлять ли случайный джиттер
     */
    public function __construct(
        private readonly float $baseDelay = 0.1,
        private readonly float $multiplier = 2.0,
        private readonly float $maxDelay = 10.0,
        private readonly bool $jitter = true,
    ) {
    }

    /**
     * Вычислить задержку перед повтором.
     *
     * @param int $attempt номер завершившейся попытки (>= 1)
     * @param float $randomFraction доля джиттера в диапазоне [0, 1) для детерминизма в тестах
     *
     * @return float задержка в секундах (>= 0)
     */
    public function delayFor(int $attempt, float $randomFraction = -1.0): float
    {
        $factor = 1.0;

        for ($step = 1; $step < $attempt; ++$step) {
            $factor *= $this->multiplier;
        }

        $delay = min($this->maxDelay, $this->baseDelay * $factor);

        if (!$this->jitter) {
            return $delay;
        }

        $fraction = $randomFraction < 0.0 ? $this->randomFraction() : $randomFraction;

        return $delay + $delay * $fraction;
    }

    /**
     * Случайная доля джиттера в диапазоне [0, 1].
     *
     * @return float доля джиттера
     */
    private function randomFraction(): float
    {
        return mt_rand() / mt_getrandmax();
    }
}
