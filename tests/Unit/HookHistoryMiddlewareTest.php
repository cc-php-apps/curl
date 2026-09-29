<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\HttpStatusException;
use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Middleware\HistoryMiddleware;
use CloudCastle\Curl\Middleware\HookMiddleware;
use CloudCastle\Curl\Middleware\HttpErrorMiddleware;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(HookMiddleware::class)]
#[CoversClass(HistoryMiddleware::class)]
#[CoversClass(HttpErrorMiddleware::class)]
final class HookHistoryMiddlewareTest extends TestCase
{
    private function request(string $url = 'https://example.com/'): Request
    {
        return new Request('GET', Uri::parse($url));
    }

    private static function response(int $status = 200): Response
    {
        return new Response($status, '', new Headers(), 'ok');
    }

    public function testHooksOnSuccess(): void
    {
        $log = [];
        $replacement = $this->request('https://example.com/signed');
        $middleware = new HookMiddleware(
            before: static function (Request $request) use (&$log, $replacement): Request {
                $log[] = sprintf('before %s', $request->uri());

                return $replacement;
            },
            success: static function (Request $request, Response $response) use (&$log): void {
                $log[] = sprintf('success %s %d', $request->uri(), $response->status());
            },
            error: static function () use (&$log): void {
                $log[] = 'error';
            },
            complete: static function (Request $request, ?Response $response, ?\Throwable $error) use (&$log): void {
                $outcome = $error instanceof \Throwable ? 'error' : 'none';
                $log[] = 'complete ' . ($response?->status() ?? 0) . ' ' . $outcome;
            },
        );

        $seen = null;
        $response = $middleware->process($this->request(), static function (Request $request) use (&$seen): Response {
            $seen = $request;

            return self::response(201);
        });

        self::assertSame(201, $response->status());
        self::assertSame($replacement, $seen);
        self::assertSame([
            'before https://example.com/',
            'success https://example.com/signed 201',
            'complete 201 none',
        ], $log);
    }

    public function testHooksOnError(): void
    {
        $log = [];
        $failure = new NetworkException('down');
        $middleware = new HookMiddleware(
            success: static function () use (&$log): void {
                $log[] = 'success';
            },
            error: static function (Request $request, \Throwable $error) use (&$log): void {
                $log[] = 'error ' . $error->getMessage();
            },
            complete: static function (Request $request, ?Response $response, ?\Throwable $error) use (&$log): void {
                $outcome = $response instanceof Response ? 'response' : 'null';
                $log[] = 'complete ' . $outcome . ' ' . ($error?->getMessage() ?? '');
            },
        );

        try {
            $middleware->process($this->request(), $this->throwing($failure));
            self::fail('Ожидалось исключение');
        } catch (NetworkException $e) {
            self::assertSame($failure, $e);
        }

        self::assertSame(['error down', 'complete null down'], $log);
    }

    public function testBeforeReturningNullKeepsRequestAndMissingHooksAreSkipped(): void
    {
        $original = $this->request();
        $seen = null;
        $middleware = new HookMiddleware(before: static fn (): ?Request => null);

        $middleware->process($original, static function (Request $request) use (&$seen): Response {
            $seen = $request;

            return self::response();
        });

        self::assertSame($original, $seen);
        self::assertSame(
            200,
            (new HookMiddleware())->process($original, static fn (): Response => self::response())->status(),
        );
    }

    public function testHistoryRecordsEntriesWithClock(): void
    {
        $times = [10.0, 10.5, 20.0, 21.25];
        $history = new HistoryMiddleware(10, static function () use (&$times): float {
            return (float) array_shift($times);
        });
        $request = $this->request();
        $failure = new NetworkException('fail');

        self::assertNull($history->last());
        $history->process($request, static fn (): Response => self::response(204));

        try {
            $history->process($request, $this->throwing($failure));
        } catch (NetworkException) {
        }

        self::assertSame(2, $history->count());
        $entries = $history->entries();
        self::assertSame($request, $entries[0]['request']);
        self::assertSame(204, $entries[0]['response']?->status());
        self::assertNull($entries[0]['error']);
        self::assertSame(10.0, $entries[0]['started']);
        self::assertSame(0.5, $entries[0]['duration']);
        self::assertNull($entries[1]['response']);
        self::assertSame($failure, $entries[1]['error']);
        self::assertSame(20.0, $entries[1]['started']);
        self::assertSame(1.25, $entries[1]['duration']);
        self::assertSame($entries[1], $history->last());

        $history->clear();
        self::assertSame([], $history->entries());
        self::assertSame(0, $history->count());
    }

    public function testHistoryKeepsOnlyLimit(): void
    {
        $history = new HistoryMiddleware(2);

        foreach ([200, 201, 202] as $status) {
            $history->process($this->request(), static fn (): Response => self::response($status));
        }

        self::assertSame(2, $history->count());
        self::assertSame(201, $history->entries()[0]['response']?->status());
        $last = $history->last();
        self::assertNotNull($last);
        self::assertSame(202, $last['response']?->status());
        self::assertGreaterThanOrEqual(0.0, $last['duration']);
        self::assertGreaterThan(1_000_000_000.0, $last['started']);
    }

    public function testHistoryDefaultLimitIsHundred(): void
    {
        $history = new HistoryMiddleware();

        for ($i = 0; $i < 101; ++$i) {
            $history->process($this->request(), static fn (): Response => self::response());
        }

        self::assertSame(100, $history->count());
    }

    public function testHistoryLimitBoundary(): void
    {
        $history = new HistoryMiddleware(1);
        $history->process($this->request(), static fn (): Response => self::response(200));

        self::assertSame(1, $history->count());
    }

    public function testHttpErrorMiddleware(): void
    {
        $middleware = new HttpErrorMiddleware();
        $ok = self::response(302);

        self::assertSame($ok, $middleware->process($this->request(), static fn (): Response => $ok));

        $this->expectException(HttpStatusException::class);
        $middleware->process($this->request(), static fn (): Response => self::response(404));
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
