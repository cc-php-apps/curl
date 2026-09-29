<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\Exception\RequestException;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Middleware\ProxyRotationMiddleware;
use CloudCastle\Curl\Middleware\RateLimitMiddleware;
use CloudCastle\Curl\Middleware\ScopingMiddleware;
use CloudCastle\Curl\Middleware\WsseAuthMiddleware;
use CloudCastle\Curl\Proxy;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Tests\Support\CurlSimulator;
use CloudCastle\Curl\Tests\Support\Recorder;
use CloudCastle\Curl\Tests\Support\SimulatedTestCase;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(RateLimitMiddleware::class)]
#[CoversClass(ProxyRotationMiddleware::class)]
#[CoversClass(WsseAuthMiddleware::class)]
#[CoversClass(ScopingMiddleware::class)]
final class RateLimitProxyWsseMiddlewareTest extends SimulatedTestCase
{
    private function request(string $url = 'https://a.example/'): Request
    {
        return new Request('GET', Uri::parse($url));
    }

    private static function ok(): Response
    {
        return new Response(200, '', new Headers(), '');
    }

    /**
     * @return list<int>
     */
    private function recorded(Recorder $sleeps): array
    {
        return $sleeps->values();
    }

    /**
     * @param list<float> $times
     * @param positive-int $limit
     */
    private function limiter(
        int $limit,
        float $interval,
        array &$times,
        Recorder $sleeps,
        bool $perHost = false,
    ): RateLimitMiddleware {
        return new RateLimitMiddleware(
            $limit,
            $interval,
            $perHost,
            static function (int $microseconds) use ($sleeps): void {
                $sleeps->record($microseconds);
            },
            static function () use (&$times): float {
                return array_shift($times) ?? 0.0;
            },
        );
    }

    public function testAllowsBurstThenWaitsForWindow(): void
    {
        $times = [0.0, 0.0, 0.5, 0.75];
        $sleeps = new Recorder();
        $limiter = $this->limiter(2, 1.0, $times, $sleeps);

        $limiter->process($this->request(), static fn (): Response => self::ok());
        $limiter->process($this->request(), static fn (): Response => self::ok());
        self::assertSame([], $this->recorded($sleeps));

        $limiter->process($this->request(), static fn (): Response => self::ok());
        self::assertSame([500_000], $this->recorded($sleeps));

        $limiter->process($this->request(), static fn (): Response => self::ok());
        self::assertSame([500_000, 250_000], $this->recorded($sleeps));
    }

    public function testWaitAdvancesVirtualTimeAndDropsOldest(): void
    {
        $times = [0.0, 0.25, 0.5];
        $sleeps = new Recorder();
        $limiter = $this->limiter(1, 1.0, $times, $sleeps);

        for ($i = 0; $i < 3; ++$i) {
            $limiter->process($this->request(), static fn (): Response => self::ok());
        }

        self::assertSame([750_000, 1_500_000], $this->recorded($sleeps));
    }

    public function testExpiredEntriesAreReindexed(): void
    {
        $times = [0.0, 0.5, 1.25, 1.25];
        $sleeps = new Recorder();
        $limiter = $this->limiter(2, 1.0, $times, $sleeps);

        for ($i = 0; $i < 4; ++$i) {
            $limiter->process($this->request(), static fn (): Response => self::ok());
        }

        self::assertSame([250_000], $this->recorded($sleeps));
    }

    public function testWindowBoundaryIsExclusive(): void
    {
        $times = [0.0, 1.0];
        $sleeps = new Recorder();
        $limiter = $this->limiter(1, 1.0, $times, $sleeps);

        $limiter->process($this->request(), static fn (): Response => self::ok());
        $limiter->process($this->request(), static fn (): Response => self::ok());

        self::assertSame([], $this->recorded($sleeps));
    }

    public function testFractionalMicrosecondsRoundUp(): void
    {
        $times = [0.0, 0.9999988];
        $sleeps = new Recorder();
        $limiter = $this->limiter(1, 1.0, $times, $sleeps);

        $limiter->process($this->request(), static fn (): Response => self::ok());
        $limiter->process($this->request(), static fn (): Response => self::ok());

        self::assertSame([2], $this->recorded($sleeps));
    }

    public function testPerHostWindows(): void
    {
        $times = [0.0, 0.0, 0.0];
        $sleeps = new Recorder();
        $limiter = $this->limiter(1, 1.0, $times, $sleeps, true);

        $limiter->process($this->request('https://a.example/'), static fn (): Response => self::ok());
        $limiter->process($this->request('https://b.example/'), static fn (): Response => self::ok());
        self::assertSame([], $this->recorded($sleeps));

        $limiter->process($this->request('https://a.example/x'), static fn (): Response => self::ok());
        self::assertSame([1_000_000], $this->recorded($sleeps));
    }

    public function testSharedWindowByDefault(): void
    {
        $times = [0.0, 0.0];
        $sleeps = [];
        $limiter = new RateLimitMiddleware(
            1,
            1.0,
            sleeper: static function (int $microseconds) use (&$sleeps): void {
                $sleeps[] = $microseconds;
            },
            clock: static function () use (&$times): float {
                return (float) array_shift($times);
            },
        );

        $limiter->process($this->request('https://a.example/'), static fn (): Response => self::ok());
        $limiter->process($this->request('https://b.example/'), static fn (): Response => self::ok());

        self::assertSame([1_000_000], $sleeps);
    }

    public function testDefaultSleeperAndClock(): void
    {
        $limiter = new RateLimitMiddleware(1, 3600.0);

        $limiter->process($this->request(), static fn (): Response => self::ok());
        $limiter->process($this->request(), static fn (): Response => self::ok());

        $sleeps = CurlSimulator::sleeps();
        self::assertCount(1, $sleeps);
        self::assertGreaterThan(3_000_000_000, $sleeps[0]);
        self::assertLessThanOrEqual(3_600_000_000, $sleeps[0]);
    }

    public function testRejectsNonPositiveInterval(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new RateLimitMiddleware(1, 0.0);
    }

    public function testProxyRoundRobin(): void
    {
        $proxies = [new Proxy('http://p1:1'), new Proxy('http://p2:2'), new Proxy('http://p3:3')];
        $middleware = new ProxyRotationMiddleware($proxies);
        $used = [];

        for ($i = 0; $i < 4; ++$i) {
            $middleware->process($this->request(), static function (Request $request) use (&$used): Response {
                $used[] = $request->options()->proxy()?->url();

                return self::ok();
            });
        }

        self::assertSame(['http://p1:1', 'http://p2:2', 'http://p3:3', 'http://p1:1'], $used);
    }

    public function testProxyFailoverTriesNextProxy(): void
    {
        $middleware = new ProxyRotationMiddleware([new Proxy('http://p1:1'), new Proxy('http://p2:2')]);
        $used = [];

        $response = $middleware->process($this->request(), static function (Request $request) use (&$used): Response {
            $used[] = $request->options()->proxy()?->url();

            if (\count($used) === 1) {
                throw new NetworkException('p1 down');
            }

            return self::ok();
        });

        self::assertSame(200, $response->status());
        self::assertSame(['http://p1:1', 'http://p2:2'], $used);
    }

    public function testProxyFailoverGivesUpAfterAllProxies(): void
    {
        $middleware = new ProxyRotationMiddleware([new Proxy('http://p1:1'), new Proxy('http://p2:2')]);
        $calls = 0;

        try {
            $middleware->process($this->request(), static function () use (&$calls): Response {
                ++$calls;

                throw new NetworkException('down ' . $calls);
            });
            self::fail('Ожидалось исключение');
        } catch (NetworkException $e) {
            self::assertSame('down 2', $e->getMessage());
        }

        self::assertSame(2, $calls);
    }

    public function testProxyWithoutFailoverFailsImmediately(): void
    {
        $middleware = new ProxyRotationMiddleware([new Proxy('http://p1:1'), new Proxy('http://p2:2')], false);
        $calls = 0;

        try {
            $middleware->process($this->request(), static function () use (&$calls): Response {
                ++$calls;

                throw new NetworkException('down');
            });
        } catch (NetworkException) {
        }

        self::assertSame(1, $calls);
    }

    public function testProxyNonNetworkErrorsAreNotRetried(): void
    {
        $middleware = new ProxyRotationMiddleware([new Proxy('http://p1:1'), new Proxy('http://p2:2')]);
        $calls = 0;

        $this->expectException(RequestException::class);

        try {
            $middleware->process($this->request(), static function () use (&$calls): Response {
                ++$calls;

                throw new RequestException('bad');
            });
        } finally {
            self::assertSame(1, $calls);
        }
    }

    public function testProxyListMustNotBeEmpty(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ProxyRotationMiddleware([]);
    }

    public function testWsseHeaders(): void
    {
        $middleware = new WsseAuthMiddleware(
            'bob',
            'secret',
            static fn (): string => 'NONCE',
            static fn (): string => '2026-01-01T00:00:00Z',
        );
        $seen = null;

        $middleware->process($this->request(), static function (Request $request) use (&$seen): Response {
            $seen = $request;

            return self::ok();
        });

        self::assertInstanceOf(Request::class, $seen);
        $digest = base64_encode(sha1('NONCE2026-01-01T00:00:00Zsecret', true));
        self::assertSame('WSSE profile="UsernameToken"', $seen->headers()->line('Authorization'));
        self::assertSame(
            'UsernameToken Username="bob", PasswordDigest="' . $digest . '", Nonce="' . base64_encode('NONCE')
            . '", Created="2026-01-01T00:00:00Z"',
            $seen->headers()->line('X-WSSE'),
        );
    }

    public function testWsseDefaultNonceAndClock(): void
    {
        $middleware = new WsseAuthMiddleware('bob', 'secret');
        $tokens = [];

        for ($i = 0; $i < 2; ++$i) {
            $middleware->process($this->request(), static function (Request $request) use (&$tokens): Response {
                $tokens[] = $request->headers()->line('X-WSSE');

                return self::ok();
            });
        }

        $first = $tokens[0] ?? '';
        self::assertMatchesRegularExpression('~Nonce="([^"]+)", Created="\d{4}-\d\d\-\d\dT\d\d:\d\d:\d\dZ"$~', $first);
        preg_match('~Nonce="([^"]+)"~', $first, $match);
        self::assertSame(16, \strlen((string) base64_decode($match[1] ?? '', true)));
        self::assertNotSame($first, $tokens[1] ?? '');
    }

    public function testScopingAppliesFirstMatchingScope(): void
    {
        $middleware = new ScopingMiddleware([
            '~^https://api\.example/~' => static fn (Request $request): Request => $request->withHeaders(
                $request->headers()->with('X-Scope', 'api'),
            ),
            '~example~' => static fn (Request $request): Request => $request->withHeaders(
                $request->headers()->with('X-Scope', 'any'),
            ),
        ]);
        $scopes = [];
        $next = static function (Request $request) use (&$scopes): Response {
            $scopes[] = $request->headers()->line('X-Scope');

            return self::ok();
        };

        $middleware->process($this->request('https://api.example/v1'), $next);
        $middleware->process($this->request('https://www.example/'), $next);
        $middleware->process($this->request('https://other.test/'), $next);

        self::assertSame(['api', 'any', ''], $scopes);
    }
}
