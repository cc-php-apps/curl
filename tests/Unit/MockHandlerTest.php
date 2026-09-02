<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\CurlException;
use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\Handler\MockHandler;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Timing;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(MockHandler::class)]
final class MockHandlerTest extends TestCase
{
    private function response(int $status): Response
    {
        return new Response($status, 'OK', new Headers(), '', new Timing(), '');
    }

    private function request(): Request
    {
        return new Request('GET', Uri::parse('https://x/'));
    }

    public function testReturnsQueuedResponsesInOrder(): void
    {
        $handler = new MockHandler([$this->response(200), $this->response(404)]);

        self::assertSame(200, $handler->handle($this->request())->status());
        self::assertSame(404, $handler->handle($this->request())->status());
    }

    public function testThrowsQueuedException(): void
    {
        $handler = new MockHandler([new NetworkException('boom')]);

        $this->expectException(NetworkException::class);
        $handler->handle($this->request());
    }

    public function testCallableReceivesRequest(): void
    {
        $handler = new MockHandler([
            fn (Request $request): Response => $this->response($request->method() === 'GET' ? 201 : 500),
        ]);

        self::assertSame(201, $handler->handle($this->request())->status());
    }

    public function testEmptyQueueThrows(): void
    {
        $this->expectException(CurlException::class);
        (new MockHandler())->handle($this->request());
    }

    public function testAppendAddsOutcomes(): void
    {
        $handler = new MockHandler();
        $handler->append($this->response(200))->append($this->response(201));

        self::assertSame(2, $handler->remaining());
        self::assertSame(200, $handler->handle($this->request())->status());
        self::assertSame(1, $handler->remaining());
    }

    public function testRecordsReceivedRequests(): void
    {
        $handler = new MockHandler([$this->response(200), $this->response(200)]);
        $handler->handle(new Request('GET', Uri::parse('https://a/')));
        $handler->handle(new Request('POST', Uri::parse('https://b/')));

        self::assertCount(2, $handler->received());
        $last = $handler->lastRequest();
        self::assertNotNull($last);
        self::assertSame('POST', $last->method());
    }

    public function testLastRequestNullBeforeAnyHandling(): void
    {
        self::assertNull((new MockHandler())->lastRequest());
    }

    public function testConstructFromIterator(): void
    {
        $generator = (static function (): \Generator {
            yield new Response(200, 'OK', new Headers(), '', new Timing(), '');
        })();
        $handler = new MockHandler($generator);

        self::assertSame(1, $handler->remaining());
    }
}
