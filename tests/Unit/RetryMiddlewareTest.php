<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\Exception\TimeoutException;
use CloudCastle\Curl\Handler\MockHandler;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Middleware\RetryMiddleware;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\RequestOptions;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Retry\Backoff;
use CloudCastle\Curl\Retry\RetryPolicy;
use CloudCastle\Curl\Tests\Support\CurlSimulator;
use CloudCastle\Curl\Tests\Support\SimulatedTestCase;
use CloudCastle\Curl\Timing;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(RetryMiddleware::class)]
final class RetryMiddlewareTest extends SimulatedTestCase
{
    /** @var list<float> */
    private array $delays = [];

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->delays = [];
    }

    private function middleware(): RetryMiddleware
    {
        return new RetryMiddleware(
            function (float $seconds): void {
                $this->delays[] = $seconds;
            },
            static fn (): float => 0.0,
        );
    }

    /**
     * @param array<string, string> $headers
     */
    /**
     * @param array<string, string> $headers
     */
    private function response(int $status, array $headers = []): Response
    {
        return new Response($status, 'S', new Headers($headers), '', new Timing(), '');
    }

    private function request(RetryPolicy $policy): Request
    {
        return new Request(
            'GET',
            Uri::parse('https://x/'),
            new Headers(),
            null,
            null,
            (new RequestOptions())->with(retry: $policy),
        );
    }

    private function dispatch(RetryPolicy $policy, MockHandler $handler): Response
    {
        return $this->middleware()->process(
            $this->request($policy),
            static fn (Request $r): Response => $handler->handle($r),
        );
    }

    private function backoff(): Backoff
    {
        return new Backoff(baseDelay: 1.0, multiplier: 2.0, maxDelay: 100.0, jitter: false);
    }

    public function testNoRetryOnSuccess(): void
    {
        $response = $this->dispatch(new RetryPolicy(3, $this->backoff()), new MockHandler([$this->response(200)]));

        self::assertSame(200, $response->status());
        self::assertSame([], $this->delays);
    }

    public function testRetriesStatusThenGivesUp(): void
    {
        $handler = new MockHandler([$this->response(503), $this->response(503), $this->response(503)]);
        $response = $this->dispatch(new RetryPolicy(2, $this->backoff()), $handler);

        self::assertSame(503, $response->status());
        self::assertSame([1.0, 2.0], $this->delays);
        self::assertSame(0, $handler->remaining());
    }

    public function testRetriesStatusThenSucceeds(): void
    {
        $handler = new MockHandler([$this->response(503), $this->response(200)]);
        $response = $this->dispatch(new RetryPolicy(3, $this->backoff()), $handler);

        self::assertSame(200, $response->status());
        self::assertSame([1.0], $this->delays);
    }

    public function testRespectsNumericRetryAfter(): void
    {
        $handler = new MockHandler([$this->response(503, ['Retry-After' => '5']), $this->response(200)]);
        $this->dispatch(new RetryPolicy(2, $this->backoff()), $handler);

        self::assertSame([5.0], $this->delays);
    }

    public function testRespectsHttpDateRetryAfter(): void
    {
        $future = gmdate('D, d M Y H:i:s \G\M\T', time() + 120);
        $handler = new MockHandler([$this->response(503, ['Retry-After' => $future]), $this->response(200)]);
        $this->dispatch(new RetryPolicy(2, $this->backoff()), $handler);

        self::assertGreaterThanOrEqual(115.0, $this->delays[0]);
        self::assertLessThanOrEqual(125.0, $this->delays[0]);
    }

    public function testPastHttpDateRetryAfterIsZero(): void
    {
        $past = gmdate('D, d M Y H:i:s \G\M\T', time() - 120);
        $handler = new MockHandler([$this->response(503, ['Retry-After' => $past]), $this->response(200)]);
        $this->dispatch(new RetryPolicy(2, $this->backoff()), $handler);

        self::assertSame(0.0, $this->delays[0]);
    }

    public function testRetriesNetworkErrorAtLimitBoundary(): void
    {
        $handler = new MockHandler([new NetworkException('boom'), $this->response(200)]);
        $response = $this->dispatch(new RetryPolicy(1, $this->backoff()), $handler);

        self::assertSame(200, $response->status());
    }

    public function testDefaultJitterUsesRandomWithoutInjectedSource(): void
    {
        $delays = [];
        $sleeper = static function (float $seconds) use (&$delays): void {
            $delays[] = $seconds;
        };
        $middleware = new RetryMiddleware($sleeper);
        $policy = new RetryPolicy(1, new Backoff(baseDelay: 1.0, multiplier: 1.0, maxDelay: 100.0, jitter: true));
        $handler = new MockHandler([$this->response(503), $this->response(200)]);

        mt_srand(555);
        $expected = 1.0 + (float) (mt_rand() / mt_getrandmax());
        mt_srand(555);
        $middleware->process($this->request($policy), static fn (Request $r): Response => $handler->handle($r));

        self::assertSame($expected, $delays[0]);
    }

    public function testInvalidRetryAfterFallsBackToBackoff(): void
    {
        $handler = new MockHandler([$this->response(503, ['Retry-After' => 'not-a-date']), $this->response(200)]);
        $this->dispatch(new RetryPolicy(2, $this->backoff()), $handler);

        self::assertSame([1.0], $this->delays);
    }

    public function testIgnoresRetryAfterWhenDisabled(): void
    {
        $policy = new RetryPolicy(2, $this->backoff(), [429, 500, 502, 503, 504], true, true, false);
        $handler = new MockHandler([$this->response(503, ['Retry-After' => '9']), $this->response(200)]);
        $this->dispatch($policy, $handler);

        self::assertSame([1.0], $this->delays);
    }

    public function testRetriesNetworkErrorThenSucceeds(): void
    {
        $handler = new MockHandler([new NetworkException('boom'), $this->response(200)]);
        $response = $this->dispatch(new RetryPolicy(2, $this->backoff()), $handler);

        self::assertSame(200, $response->status());
        self::assertSame([1.0], $this->delays);
    }

    public function testRethrowsNetworkErrorWhenExhausted(): void
    {
        $handler = new MockHandler([new NetworkException('a'), new NetworkException('b')]);

        $this->expectException(NetworkException::class);
        $this->dispatch(new RetryPolicy(1, $this->backoff()), $handler);
    }

    public function testDoesNotRetryNetworkErrorWhenDisabled(): void
    {
        $policy = new RetryPolicy(3, $this->backoff(), [503], false, true, true);
        $handler = new MockHandler([new NetworkException('nope')]);

        $this->expectException(NetworkException::class);
        $this->dispatch($policy, $handler);
    }

    public function testRetriesTimeout(): void
    {
        $timeout = TimeoutException::forRequest('GET', 'https://x/', 1.0, CURLE_OPERATION_TIMEDOUT);
        $handler = new MockHandler([$timeout, $this->response(200)]);
        $response = $this->dispatch(new RetryPolicy(2, $this->backoff()), $handler);

        self::assertSame(200, $response->status());
        self::assertSame([1.0], $this->delays);
    }

    public function testDoesNotRetryTimeoutWhenDisabled(): void
    {
        $policy = new RetryPolicy(3, $this->backoff(), [503], true, false, true);
        $timeout = TimeoutException::forRequest('GET', 'https://x/', 1.0, CURLE_OPERATION_TIMEDOUT);
        $handler = new MockHandler([$timeout]);

        $this->expectException(TimeoutException::class);
        $this->dispatch($policy, $handler);
    }

    public function testDefaultSleeperConvertsSecondsToMicrosecondsRoundingUp(): void
    {
        $middleware = new RetryMiddleware();
        $handler = new MockHandler([$this->response(503), $this->response(200)]);
        $policy = new RetryPolicy(1, new Backoff(baseDelay: 0.0000015, multiplier: 1.0, maxDelay: 1.0, jitter: false));

        $middleware->process($this->request($policy), static fn (Request $r): Response => $handler->handle($r));

        self::assertSame([2], CurlSimulator::sleeps());
    }

    public function testDefaultSleeperConvertsSecondsToMicrosecondsRoundingDown(): void
    {
        $middleware = new RetryMiddleware();
        $handler = new MockHandler([$this->response(503), $this->response(200)]);
        $policy = new RetryPolicy(1, new Backoff(baseDelay: 0.0000014, multiplier: 1.0, maxDelay: 1.0, jitter: false));

        $middleware->process($this->request($policy), static fn (Request $r): Response => $handler->handle($r));

        self::assertSame([1], CurlSimulator::sleeps());
    }
}
