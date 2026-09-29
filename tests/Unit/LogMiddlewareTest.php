<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Middleware\LogMiddleware;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Security\Redactor;
use CloudCastle\Curl\Tests\Support\RecordingLogger;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

#[CoversClass(LogMiddleware::class)]
final class LogMiddlewareTest extends TestCase
{
    private function logger(): RecordingLogger
    {
        return new RecordingLogger();
    }

    /**
     * @return \Closure(): float
     */
    private function clock(float ...$times): \Closure
    {
        return static function () use (&$times): float {
            return array_shift($times) ?? 0.0;
        };
    }

    private function request(): Request
    {
        return new Request('POST', Uri::parse('https://user:pw@example.com/api'));
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function levels(): iterable
    {
        yield 'success' => [200, LogLevel::DEBUG];

        yield 'redirect' => [399, LogLevel::DEBUG];

        yield 'client error lower bound' => [400, LogLevel::WARNING];

        yield 'client error upper bound' => [499, LogLevel::WARNING];

        yield 'server error' => [500, LogLevel::CRITICAL];
    }

    #[DataProvider('levels')]
    public function testLogsResponseWithLevel(int $status, string $level): void
    {
        $logger = $this->logger();
        $middleware = new LogMiddleware(
            $logger,
            new Redactor(),
            LogLevel::DEBUG,
            LogLevel::CRITICAL,
            $this->clock(1.0, 1.25),
        );

        $middleware->process($this->request(), static fn (): Response => new Response($status, '', new Headers(), ''));

        self::assertSame([[
            $level,
            'HTTP {method} {url} → {status} за {duration_ms} мс',
            ['method' => 'POST', 'url' => 'https://***@example.com/api', 'status' => $status, 'duration_ms' => 250.0],
        ]], $logger->records);
    }

    public function testLogsErrorAndRethrows(): void
    {
        $logger = $this->logger();
        $middleware = new LogMiddleware(
            $logger,
            (new Redactor())->withSecret('pw'),
            clock: $this->clock(5.0, 5.123456),
        );
        $failure = new NetworkException('refused https://user:pw@example.com/api');

        try {
            $middleware->process($this->request(), $this->throwing($failure));
            self::fail('Ожидалось исключение');
        } catch (NetworkException $e) {
            self::assertSame($failure, $e);
        }

        self::assertSame([[
            LogLevel::ERROR,
            'HTTP {method} {url} завершился ошибкой: {error}',
            [
                'method' => 'POST',
                'url' => 'https://***@example.com/api',
                'error' => 'refused https://user:***@example.com/api',
                'duration_ms' => 123.46,
            ],
        ]], $logger->records);
    }

    public function testDefaultsUseInfoAndRealClock(): void
    {
        $logger = $this->logger();

        (new LogMiddleware($logger))->process(
            $this->request(),
            static fn (): Response => new Response(200, '', new Headers(), ''),
        );

        self::assertSame(LogLevel::INFO, $logger->records[0][0]);
        $duration = $logger->records[0][2]['duration_ms'] ?? null;
        self::assertIsFloat($duration);
        self::assertGreaterThanOrEqual(0.0, $duration);
        self::assertLessThan(1000.0, $duration);
    }

    /**
     * @return \Closure(): never
     */
    private function throwing(\Throwable $error): \Closure
    {
        return static function () use ($error): never {
            throw $error;
        };
    }
}
