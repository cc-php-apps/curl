<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

use CloudCastle\Curl\Exception\CurlException;

/**
 * Ленивый промис результата запроса.
 *
 * Вычисление откладывается до первого вызова {@see Promise::wait()} и
 * выполняется ровно один раз: результат (значение или исключение) запоминается.
 * Цепочки {@see Promise::then()} / {@see Promise::otherwise()} строят новые
 * промисы, не запуская обмен раньше времени. Комбинаторы {@see Promise::all()},
 * {@see Promise::settle()} и {@see Promise::any()} собирают наборы промисов.
 * Промис-результат обработчика разворачивается автоматически.
 *
 * @api
 */
final class Promise
{
    public const PENDING = 'pending';

    public const FULFILLED = 'fulfilled';

    public const REJECTED = 'rejected';

    /** Текущее состояние. */
    private string $state = self::PENDING;

    /** Значение выполненного промиса. */
    private mixed $value = null;

    /** Причина отклонения. */
    private ?\Throwable $reason = null;

    /**
     * @param (\Closure(): mixed)|null $resolver вычисление результата (вызывается один раз)
     */
    public function __construct(private ?\Closure $resolver)
    {
    }

    /**
     * Уже выполненный промис.
     *
     * @param mixed $value значение
     *
     * @return self выполненный промис
     */
    public static function resolve(mixed $value): self
    {
        return new self(static fn (): mixed => $value);
    }

    /**
     * Уже отклонённый промис.
     *
     * @param \Throwable $reason причина
     *
     * @return self отклонённый промис
     */
    public static function reject(\Throwable $reason): self
    {
        return new self(static function () use ($reason): never {
            throw $reason;
        });
    }

    /**
     * Промис значений всех промисов (с сохранением ключей).
     *
     * Отклоняется первой же ошибкой.
     *
     * @param array<array-key, self> $promises набор промисов
     *
     * @return self промис массива значений
     */
    public static function all(array $promises): self
    {
        return new self(static fn (): array => array_map(
            static fn (self $promise): mixed => $promise->wait(),
            $promises,
        ));
    }

    /**
     * Промис итогов всех промисов: для каждого — состояние и значение/причина.
     *
     * Никогда не отклоняется.
     *
     * @param iterable<array-key, self> $promises набор промисов
     *
     * @return self промис массива `['state' => …, 'value' => …]` / `['state' => …, 'reason' => …]`
     */
    public static function settle(iterable $promises): self
    {
        return new self(static function () use ($promises): array {
            $outcomes = [];

            foreach ($promises as $key => $promise) {
                try {
                    $outcomes[$key] = ['state' => self::FULFILLED, 'value' => $promise->wait()];
                } catch (\Throwable $e) {
                    $outcomes[$key] = ['state' => self::REJECTED, 'reason' => $e];
                }
            }

            return $outcomes;
        });
    }

    /**
     * Промис первого успешного значения.
     *
     * Отклоняется, только если отклонены все промисы (причина — последняя ошибка).
     *
     * @param iterable<array-key, self> $promises набор промисов
     *
     * @return self промис первого значения
     */
    public static function any(iterable $promises): self
    {
        return new self(static function () use ($promises): mixed {
            $last = new CurlException('Нет промисов для выбора первого успешного результата.');

            foreach ($promises as $promise) {
                try {
                    return $promise->wait();
                } catch (\Throwable $e) {
                    $last = $e;
                }
            }

            throw $last;
        });
    }

    /**
     * Продолжить цепочку обработчиками результата.
     *
     * @param (callable(mixed): mixed)|null $onFulfilled обработчик значения
     * @param (callable(\Throwable): mixed)|null $onRejected обработчик ошибки
     *
     * @return self новый промис
     */
    public function then(?callable $onFulfilled = null, ?callable $onRejected = null): self
    {
        return new self(function () use ($onFulfilled, $onRejected): mixed {
            $this->settleOnce();

            if ($this->reason instanceof \Throwable) {
                if ($onRejected === null) {
                    throw $this->reason;
                }

                return $onRejected($this->reason);
            }

            return $onFulfilled === null ? $this->value : $onFulfilled($this->value);
        });
    }

    /**
     * Продолжить цепочку обработчиком ошибки.
     *
     * @param callable(\Throwable): mixed $onRejected обработчик ошибки
     *
     * @return self новый промис
     */
    public function otherwise(callable $onRejected): self
    {
        return $this->then(null, $onRejected);
    }

    /**
     * Дождаться результата (выполнить вычисление, если оно ещё не выполнено).
     *
     * @return mixed значение промиса
     *
     * @throws \Throwable причина отклонения
     */
    public function wait(): mixed
    {
        $this->settleOnce();

        if ($this->reason instanceof \Throwable) {
            throw $this->reason;
        }

        return $this->value;
    }

    /**
     * Текущее состояние промиса.
     *
     * @return string {@see Promise::PENDING}, {@see Promise::FULFILLED} или {@see Promise::REJECTED}
     */
    public function state(): string
    {
        return $this->state;
    }

    /**
     * Выполнить вычисление один раз и запомнить итог.
     */
    private function settleOnce(): void
    {
        $resolver = $this->resolver;

        if (!$resolver instanceof \Closure) {
            return;
        }

        $this->resolver = null;

        try {
            $this->value = $this->unwrap($resolver());
            $this->state = self::FULFILLED;
        } catch (\Throwable $e) {
            $this->reason = $e;
            $this->state = self::REJECTED;
        }
    }

    /**
     * Развернуть промис-результат обработчика.
     *
     * @param mixed $value результат обработчика
     *
     * @return mixed итоговое значение
     *
     * @throws \Throwable причина отклонения вложенного промиса
     */
    private function unwrap(mixed $value): mixed
    {
        return $value instanceof self ? $value->wait() : $value;
    }
}
