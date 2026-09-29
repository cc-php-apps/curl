<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Client;
use CloudCastle\Curl\EventSource\EventSource;
use CloudCastle\Curl\EventSource\ServerSentEvent;
use CloudCastle\Curl\Exception\HttpStatusException;
use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\Handler\MockHandler;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\RequestOptions;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Timing;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(EventSource::class)]
final class EventSourceTest extends TestCase
{
    /** @var list<int> */
    private array $sleeps = [];

    /** @var list<Request> */
    private array $requests = [];

    public function testEventsAreDeliveredUntilStreamEnds(): void
    {
        $handler = new MockHandler([$this->stream(["event: tick\ndata: 1\n\n", "data: 2\n\n"])]);
        $client = new Client($handler, options: (new RequestOptions())->with(timeout: 5.0, connectTimeout: 7.0));
        $events = [];

        $this->source($client)->listen(
            'https://example.com/sse',
            static function (ServerSentEvent $event) use (&$events): void {
                $events[] = [$event->type(), $event->data()];
            },
        );

        self::assertSame([['tick', '1'], ['message', '2']], $events);
        self::assertSame([], $this->sleeps);
        $request = $this->requests[0];
        self::assertSame('GET', $request->method());
        self::assertSame('text/event-stream', $request->headers()->first('Accept'));
        self::assertSame('no-cache', $request->headers()->first('Cache-Control'));
        self::assertFalse($request->headers()->has('Last-Event-ID'));
        self::assertSame(0.0, $request->options()->timeout());
        self::assertSame(7.0, $request->options()->connectTimeout());
    }

    public function testListenerMayStopTheStream(): void
    {
        $handler = new MockHandler([$this->stream(["data: 1\n\ndata: 2\n\n", "data: 3\n\n"])]);
        $events = [];

        $this->source(new Client($handler))->listen(
            'https://example.com/sse',
            static function (ServerSentEvent $event) use (&$events): bool {
                $events[] = $event->data();

                return false;
            },
        );

        self::assertSame(['1'], $events);
    }

    public function testReconnectsWithLastEventIdAndServerRetry(): void
    {
        $handler = new MockHandler([
            $this->stream(["id: 5\nretry: 1500\ndata: a\n\n"], new NetworkException('reset')),
            $this->stream(["data: b\n\n"]),
        ]);
        $events = [];

        $this->source(new Client($handler))->listen(
            'https://example.com/sse',
            static function (ServerSentEvent $event) use (&$events): void {
                $events[] = $event->data();
            },
        );

        self::assertSame(['a', 'b'], $events);
        self::assertSame([1_500_000], $this->sleeps);
        self::assertSame('5', $this->requests[1]->headers()->first('Last-Event-ID'));
    }

    public function testDefaultRetryAndReconnectLimit(): void
    {
        $failure = new NetworkException('down');
        $handler = new MockHandler([$failure, $failure, $failure, $failure]);

        try {
            $this->source(new Client($handler))->listen('https://example.com/sse', static fn (): bool => true);
            self::fail('Ожидалась сетевая ошибка.');
        } catch (NetworkException $e) {
            self::assertSame($failure, $e);
        }

        self::assertSame([3_000_000, 3_000_000, 3_000_000], $this->sleeps);
    }

    public function testCustomReconnectLimit(): void
    {
        $handler = new MockHandler([new NetworkException('a'), new NetworkException('b')]);

        $this->expectExceptionMessage('b');

        try {
            $source = new EventSource(new Client($handler), 1, $this->sleeper(...));
            $source->listen('https://example.com/sse', static fn (): bool => true);
        } finally {
            self::assertSame([3_000_000], $this->sleeps);
        }
    }

    public function testHttpErrorIsNotRetried(): void
    {
        $handler = new MockHandler([new Response(503, 'Busy', new Headers(), '', new Timing(), '')]);

        $this->expectException(HttpStatusException::class);

        try {
            $this->source(new Client($handler))->listen('https://example.com/sse', static fn (): bool => true);
        } finally {
            self::assertSame([], $this->sleeps);
        }
    }

    public function testDefaultSleeperWaits(): void
    {
        $handler = new MockHandler([
            $this->stream(["retry: 1\n\n"], new NetworkException('reset')),
            $this->stream([]),
        ]);

        (new EventSource(new Client($handler)))->listen('https://example.com/sse', static fn (): bool => true);

        self::assertCount(2, $handler->received());
    }

    private function source(Client $client): EventSource
    {
        return new EventSource($client, sleeper: $this->sleeper(...));
    }

    private function sleeper(int $microseconds): void
    {
        $this->sleeps[] = $microseconds;
    }

    /**
     * @param list<string> $chunks
     *
     * @return \Closure(Request): Response
     */
    private function stream(array $chunks, ?\Throwable $failure = null): \Closure
    {
        return function (Request $request) use ($chunks, $failure): Response {
            $this->requests[] = $request;
            $sink = $request->sink();

            foreach ($chunks as $chunk) {
                if (\is_callable($sink) && $sink($chunk) === false) {
                    break;
                }
            }

            if ($failure instanceof \Throwable) {
                throw $failure;
            }

            return new Response(200, 'OK', new Headers(), '', new Timing(), '');
        };
    }
}
