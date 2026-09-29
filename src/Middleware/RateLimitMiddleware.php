<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Middleware;

use CloudCastle\Curl\Contract\MiddlewareInterface;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;
use InvalidArgumentException;

/**
 * Ограничение частоты запросов скользящим окном.
 *
 * Пропускает не более `$limit` запросов за `$interval` секунд — глобально или
 * отдельно для каждого хоста. Если окно заполнено, звено ждёт ровно столько,
 * сколько нужно до освобождения слота (а не отклоняет запрос), — так клиент
 * соблюдает квоты внешних API без ошибок 429.
 *
 * @api
 */
final class RateLimitMiddleware implements MiddlewareInterface
{
    /**
     * @var array<string, list<float>> моменты отправки в текущем окне по ключу
     */
    private array $windows = [];

    /** @var callable(int): void */
    private readonly mixed $sleeper;

    /** @var callable(): float */
    private readonly mixed $clock;

    /**
     * @param positive-int $limit максимум запросов в окне
     * @param float $interval длина окна в секундах
     * @param bool $perHost считать ли лимит отдельно для каждого хоста
     * @param (callable(int): void)|null $sleeper пауза в микросекундах (для тестов)
     * @param (callable(): float)|null $clock источник времени в секундах (для тестов)
     *
     * @throws InvalidArgumentException если окно не положительное
     */
    public function __construct(
        private readonly int $limit,
        private readonly float $interval,
        private readonly bool $perHost = false,
        ?callable $sleeper = null,
        ?callable $clock = null,
    ) {
        if ($interval <= 0.0) {
            throw new InvalidArgumentException('Длина окна ограничения частоты должна быть положительной.');
        }

        $this->sleeper = $sleeper ?? usleep(...);
        $this->clock = $clock ?? static fn (): float => microtime(true);
    }

    /**
     * {@inheritDoc}
     *
     * @param callable(Request): Response $next следующий обработчик конвейера
     */
    #[\Override]
    public function process(Request $request, callable $next): Response
    {
        $key = $this->perHost ? $request->uri()->host() : '';
        $now = ($this->clock)();
        $window = array_values(array_filter(
            $this->windows[$key] ?? [],
            fn (float $sent): bool => $sent > $now - $this->interval,
        ));

        if (\count($window) >= $this->limit) {
            $wait = $window[0] + $this->interval - $now;
            ($this->sleeper)((int) ceil($wait * 1_000_000.0));
            $now += $wait;
            array_shift($window);
        }

        $window[] = $now;
        $this->windows[$key] = $window;

        return $next($request);
    }
}
