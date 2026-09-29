<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Middleware;

use CloudCastle\Curl\Contract\MiddlewareInterface;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Security\Redactor;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

/**
 * Журналирование обменов в PSR-3 логгер.
 *
 * Пишет метод, адрес (очищенный от секретов), код ответа и длительность.
 * Уровень выбирается по исходу: успех — `$successLevel`, 4xx — `warning`,
 * 5xx и исключения — `$errorLevel`. Секреты (токены в строке запроса,
 * учётные данные в адресе, текст ошибок) маскируются {@see Redactor}.
 *
 * @api
 */
final class LogMiddleware implements MiddlewareInterface
{
    /**
     * Источник времени в секундах.
     *
     * @var \Closure(): float
     */
    private readonly \Closure $clock;

    /**
     * @param LoggerInterface $logger PSR-3 логгер
     * @param Redactor $redactor маскирование секретов
     * @param string $successLevel уровень успешных обменов
     * @param string $errorLevel уровень ошибок сервера и исключений
     * @param (\Closure(): float)|null $clock источник времени в секундах или `null` для `microtime(true)`
     */
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly Redactor $redactor = new Redactor(),
        private readonly string $successLevel = LogLevel::INFO,
        private readonly string $errorLevel = LogLevel::ERROR,
        ?\Closure $clock = null,
    ) {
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
        $started = ($this->clock)();
        $context = ['method' => $request->method(), 'url' => $this->redactor->redactUrl((string) $request->uri())];

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            $context['error'] = $this->redactor->redactString($e->getMessage());
            $context['duration_ms'] = $this->elapsed($started);
            $this->logger->log($this->errorLevel, 'HTTP {method} {url} завершился ошибкой: {error}', $context);

            throw $e;
        }

        $context['status'] = $response->status();
        $context['duration_ms'] = $this->elapsed($started);
        $this->logger->log(
            $this->level($response->status()),
            'HTTP {method} {url} → {status} за {duration_ms} мс',
            $context,
        );

        return $response;
    }

    /**
     * Уровень записи по коду ответа.
     *
     * @param int $status код ответа
     *
     * @return string уровень PSR-3
     */
    private function level(int $status): string
    {
        if ($status >= 500) {
            return $this->errorLevel;
        }

        return $status >= 400 ? LogLevel::WARNING : $this->successLevel;
    }

    /**
     * Длительность с момента начала в миллисекундах.
     *
     * @param float $started момент начала, с
     *
     * @return float миллисекунды (с точностью до сотых)
     */
    private function elapsed(float $started): float
    {
        return round((($this->clock)() - $started) * 1000.0, 2);
    }
}
