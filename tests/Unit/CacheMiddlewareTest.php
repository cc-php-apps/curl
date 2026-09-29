<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Cache\SimpleCache;
use CloudCastle\Cache\Store\ArrayStore;
use CloudCastle\Clock\SystemClock;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Middleware\CacheMiddleware;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(CacheMiddleware::class)]
final class CacheMiddlewareTest extends TestCase
{
    private SimpleCache $cache;

    private int $now = 1000;

    /** @var list<Request> */
    private array $sent = [];

    /** @var list<Response> */
    private array $queue = [];

    #[\Override]
    protected function setUp(): void
    {
        $this->cache = new SimpleCache(new ArrayStore(SystemClock::system()));
    }

    private function middleware(int $defaultTtl = 0): CacheMiddleware
    {
        return new CacheMiddleware($this->cache, $defaultTtl, fn (): int => $this->now);
    }

    /**
     * @param array<string, string> $headers
     */
    private function response(int $status, array $headers = [], string $body = 'body'): Response
    {
        return new Response($status, 'Reason ' . $status, new Headers($headers), $body);
    }

    /**
     * @param non-empty-string $method
     * @param array<string, string> $headers
     */
    private function request(
        string $method = 'GET',
        string $url = 'https://example.com/r',
        array $headers = [],
    ): Request {
        return new Request($method, Uri::parse($url), new Headers($headers));
    }

    private function stored(string $method = 'GET', string $url = 'https://example.com/r'): bool
    {
        return $this->cache->has('cloud-castle.curl.' . sha1($url) . '.' . $method);
    }

    /**
     * @phpstan-impure
     */
    private function send(CacheMiddleware $middleware, Request $request): Response
    {
        return $middleware->process($request, function (Request $request): Response {
            $this->sent[] = $request;

            return array_shift($this->queue) ?? $this->response(599);
        });
    }

    public function testFreshResponseIsServedFromCache(): void
    {
        $middleware = $this->middleware();
        $this->queue = [$this->response(200, ['Cache-Control' => 'public, max-age=60', 'X-A' => 'b'], 'cached')];

        $first = $this->send($middleware, $this->request());
        self::assertTrue($this->stored());
        self::assertFalse($this->stored('GET', 'https://example.com/other'));
        $this->now = 1059;
        $second = $this->send($middleware, $this->request('GET', 'https://user:pw@example.com/r'));

        self::assertCount(1, $this->sent);
        self::assertSame('cached', $first->body());
        self::assertSame(200, $second->status());
        self::assertSame('Reason 200', $second->reason());
        self::assertSame('b', $second->header('X-A'));
        self::assertSame('cached', $second->body());
    }

    public function testEntryExpiresExactlyAtLifetime(): void
    {
        $middleware = $this->middleware();
        $this->queue = [$this->response(200, ['Cache-Control' => 'max-age=60']), $this->response(200, [], 'fresh')];

        $this->send($middleware, $this->request());
        $this->now = 1060;

        self::assertSame('fresh', $this->send($middleware, $this->request())->body());
        self::assertCount(2, $this->sent);
    }

    public function testStaleEntryIsRevalidatedWithValidators(): void
    {
        $middleware = $this->middleware();
        $this->queue = [
            $this->response(
                200,
                ['Cache-Control' => 'max-age=10', 'ETag' => '"v1"', 'Last-Modified' => 'Mon, 01 Jan 2024 00:00:00 GMT'],
                'orig',
            ),
            $this->response(304, ['Cache-Control' => 'max-age=100']),
        ];

        $this->send($middleware, $this->request());
        $this->now = 2000;
        $revalidated = $this->send($middleware, $this->request());

        self::assertSame('"v1"', $this->sent[1]->headers()->line('If-None-Match'));
        self::assertSame('Mon, 01 Jan 2024 00:00:00 GMT', $this->sent[1]->headers()->line('If-Modified-Since'));
        self::assertSame(200, $revalidated->status());
        self::assertSame('orig', $revalidated->body());

        $this->now = 2099;
        self::assertSame('orig', $this->send($middleware, $this->request())->body());
        self::assertCount(2, $this->sent);
    }

    public function testRevalidationWithoutValidatorsSendsPlainRequest(): void
    {
        $middleware = $this->middleware();
        $this->queue = [$this->response(200, ['Cache-Control' => 'max-age=1']), $this->response(200, [], 'new')];

        $this->send($middleware, $this->request());
        $this->now = 5000;
        $this->send($middleware, $this->request('GET', 'https://example.com/r', ['Accept' => 'text/plain']));

        self::assertFalse($this->sent[1]->headers()->has('If-None-Match'));
        self::assertFalse($this->sent[1]->headers()->has('If-Modified-Since'));
        self::assertSame('text/plain', $this->sent[1]->headers()->line('Accept'));
    }

    public function testNotModifiedWithoutEntryIsPassedThrough(): void
    {
        $middleware = $this->middleware();
        $this->queue = [$this->response(304)];

        self::assertSame(304, $this->send($middleware, $this->request())->status());
    }

    public function testRequestNoCacheForcesRevalidation(): void
    {
        $middleware = $this->middleware();
        $this->queue = [$this->response(200, ['Cache-Control' => 'max-age=60', 'ETag' => '"e"']), $this->response(304)];

        $this->send($middleware, $this->request());
        $this->send($middleware, $this->request('GET', 'https://example.com/r', ['Cache-Control' => 'no-cache']));

        self::assertCount(2, $this->sent);
        self::assertSame('"e"', $this->sent[1]->headers()->line('If-None-Match'));
    }

    public function testRequestNoStoreAndSinkBypassCache(): void
    {
        $middleware = $this->middleware();
        $this->queue = [
            $this->response(200, ['Cache-Control' => 'max-age=60']),
            $this->response(200, ['Cache-Control' => 'max-age=60']),
            $this->response(200, [], 'third'),
        ];

        $this->send(
            $middleware,
            $this->request('GET', 'https://example.com/r', ['Cache-Control' => 'private, no-store']),
        );
        $sinkRequest = new Request(
            'GET',
            Uri::parse('https://example.com/r'),
            sink: static fn (string $chunk): int => \strlen($chunk),
        );
        $this->send($middleware, $sinkRequest);

        self::assertSame('third', $this->send($middleware, $this->request())->body());
        self::assertCount(3, $this->sent);
    }

    /**
     * @return iterable<string, array{int, array<string, string>}>
     */
    public static function uncacheable(): iterable
    {
        yield 'server error' => [500, ['Cache-Control' => 'max-age=60']];

        yield 'created' => [201, ['Cache-Control' => 'max-age=60']];

        yield 'vary star' => [200, ['Cache-Control' => 'max-age=60', 'Vary' => 'Accept, *']];

        yield 'no-store' => [200, ['Cache-Control' => 'max-age=60, no-store']];

        yield 'no lifetime' => [200, []];

        yield 'zero max-age' => [200, ['Cache-Control' => 'max-age=0']];

        yield 'expired Expires' => [200, ['Expires' => 'Thu, 01 Jan 1970 00:16:40 GMT']];
    }

    /**
     * @param array<string, string> $headers
     */
    #[DataProvider('uncacheable')]
    public function testUncacheableResponsesAreNotStored(int $status, array $headers): void
    {
        $middleware = $this->middleware();
        $this->queue = [$this->response($status, $headers), $this->response(200, [], 'second')];

        $this->send($middleware, $this->request());
        self::assertFalse($this->stored());

        self::assertSame('second', $this->send($middleware, $this->request())->body());
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function cacheableStatuses(): iterable
    {
        foreach ([200, 203, 204, 300, 301, 404, 410] as $status) {
            yield (string) $status => [$status];
        }
    }

    #[DataProvider('cacheableStatuses')]
    public function testCacheableStatuses(int $status): void
    {
        $middleware = $this->middleware();
        $this->queue = [$this->response($status, ['Cache-Control' => 'max-age=5'], 'x')];

        $this->send($middleware, $this->request());

        self::assertSame($status, $this->send($middleware, $this->request())->status());
        self::assertCount(1, $this->sent);
    }

    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function validators(): iterable
    {
        yield 'etag' => [['ETag' => '"x"']];

        yield 'last-modified' => [['Last-Modified' => 'yesterday']];
    }

    /**
     * @param array<string, string> $headers
     */
    #[DataProvider('validators')]
    public function testValidatedResponseWithoutLifetimeIsStored(array $headers): void
    {
        $this->queue = [$this->response(200, $headers)];
        $this->send($this->middleware(), $this->request('GET', 'https://example.com/v'));

        self::assertTrue($this->stored('GET', 'https://example.com/v'));
    }

    public function testNoCacheResponseIsAlwaysRevalidated(): void
    {
        $middleware = $this->middleware();
        $this->queue = [
            $this->response(200, ['Cache-Control' => 'no-cache, max-age=60'], 'a'),
            $this->response(200, [], 'b'),
        ];

        $this->send($middleware, $this->request());

        self::assertSame('b', $this->send($middleware, $this->request())->body());
        self::assertCount(2, $this->sent);
    }

    public function testDefaultTtlIsZeroAndMustNotBeNegative(): void
    {
        $middleware = new CacheMiddleware($this->cache, clock: fn (): int => $this->now);
        $this->queue = [$this->response(200)];
        $this->send($middleware, $this->request());

        self::assertFalse($this->stored());

        $this->expectException(\InvalidArgumentException::class);
        new CacheMiddleware($this->cache, -1);
    }

    public function testNoCacheResponseWithValidatorIsStoredButAlwaysRevalidated(): void
    {
        $middleware = $this->middleware();
        $this->queue = [
            $this->response(200, ['Cache-Control' => 'no-cache', 'Last-Modified' => 'yesterday'], 'v'),
            $this->response(304),
        ];

        $this->send($middleware, $this->request());

        self::assertSame('v', $this->send($middleware, $this->request())->body());
        self::assertSame('yesterday', $this->sent[1]->headers()->line('If-Modified-Since'));
    }

    public function testExpiresHeaderAndDefaultTtl(): void
    {
        $middleware = $this->middleware();
        $this->queue = [$this->response(200, ['Expires' => 'Thu, 01 Jan 1970 00:16:41 GMT'])];

        $this->send($middleware, $this->request());
        self::assertSame('body', $this->send($middleware, $this->request())->body());
        self::assertCount(1, $this->sent);

        $withDefault = $this->middleware(30);
        $this->queue = [$this->response(200, ['Expires' => 'garbage'], 'd')];
        $this->send($withDefault, $this->request('GET', 'https://example.com/d'));
        $this->now = 1029;

        self::assertSame('d', $this->send($withDefault, $this->request('GET', 'https://example.com/d'))->body());
        self::assertCount(2, $this->sent);
    }

    public function testDirectivesNeedWordBoundary(): void
    {
        $middleware = $this->middleware();
        $this->queue = [$this->response(200, ['Cache-Control' => 'no-cachex, no-storex, max-age=60'], 'kept')];

        $this->send($middleware, $this->request());
        $this->send(
            $middleware,
            $this->request('GET', 'https://example.com/r', ['Cache-Control' => 'no-cachey, no-storey']),
        );

        self::assertCount(1, $this->sent);
    }

    public function testQuotedAndUppercaseMaxAge(): void
    {
        $middleware = $this->middleware();
        $this->queue = [$this->response(200, ['Cache-Control' => 'public,MAX-AGE = "20"'])];

        $this->send($middleware, $this->request());
        $this->now = 1019;

        self::assertSame('body', $this->send($middleware, $this->request())->body());
        self::assertCount(1, $this->sent);
    }

    public function testSharedMaxAgeIsNotMaxAge(): void
    {
        $middleware = $this->middleware();
        $this->queue = [$this->response(200, ['Cache-Control' => 's-maxage=60']), $this->response(200, [], 'again')];

        $this->send($middleware, $this->request());

        self::assertSame('again', $this->send($middleware, $this->request())->body());
    }

    public function testVaryHeadersSelectEntry(): void
    {
        $middleware = $this->middleware();
        $this->queue = [
            $this->response(200, ['Cache-Control' => 'max-age=60', 'Vary' => 'Accept, , Accept-Language'], 'json'),
            $this->response(200, [], 'xml'),
        ];
        $json = ['Accept' => 'application/json', 'Accept-Language' => 'ru'];

        $this->send($middleware, $this->request('GET', 'https://example.com/r', $json));
        self::assertSame(
            'json',
            $this->send($middleware, $this->request('GET', 'https://example.com/r', $json))->body(),
        );
        self::assertSame(
            'xml',
            $this->send(
                $middleware,
                $this->request(
                    'GET',
                    'https://example.com/r',
                    ['Accept' => 'application/json', 'Accept-Language' => 'en'],
                ),
            )->body(),
        );
        self::assertCount(2, $this->sent);
    }

    public function testUnsafeMethodInvalidatesGetAndHead(): void
    {
        $middleware = $this->middleware();
        $this->queue = [
            $this->response(200, ['Cache-Control' => 'max-age=60'], 'get'),
            $this->response(200, ['Cache-Control' => 'max-age=60'], 'head'),
            $this->response(201, ['Cache-Control' => 'max-age=60'], 'post'),
            $this->response(200, [], 'get2'),
            $this->response(200, [], 'head2'),
        ];

        $this->send($middleware, $this->request('GET'));
        $this->send($middleware, $this->request('HEAD'));
        self::assertSame('get', $this->send($middleware, $this->request('GET'))->body());
        self::assertSame('head', $this->send($middleware, $this->request('HEAD'))->body());

        self::assertSame('post', $this->send($middleware, $this->request('POST'))->body());

        self::assertSame('get2', $this->send($middleware, $this->request('GET'))->body());
        self::assertSame('head2', $this->send($middleware, $this->request('HEAD'))->body());
    }

    public function testPostIsNeverCached(): void
    {
        $middleware = $this->middleware();
        $this->queue = [$this->response(200, ['Cache-Control' => 'max-age=60'], 'a'), $this->response(200, [], 'b')];

        $this->send($middleware, $this->request('POST'));

        self::assertSame('b', $this->send($middleware, $this->request('POST'))->body());
    }

    public function testDefaultClock(): void
    {
        $middleware = new CacheMiddleware($this->cache);
        $this->queue = [$this->response(200, ['Cache-Control' => 'max-age=3600'], 'real')];

        $this->send($middleware, $this->request());

        self::assertSame('real', $this->send($middleware, $this->request())->body());
        self::assertCount(1, $this->sent);
    }
}
