<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Cookie\Cookie;
use CloudCastle\Curl\Cookie\CookieJar;
use CloudCastle\Curl\Handler\MockHandler;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Middleware\CookieMiddleware;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Timing;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CookieMiddleware::class)]
final class CookieMiddlewareTest extends TestCase
{
    private function request(?Headers $headers = null): Request
    {
        return new Request('GET', Uri::parse('https://example.com/'), $headers ?? new Headers());
    }

    private function respond(MockHandler $handler, Request $request): Request
    {
        $received = null;
        (new CookieMiddleware($this->jar))->process(
            $request,
            static function (Request $r) use ($handler, &$received): Response {
                $received = $r;

                return $handler->handle($r);
            },
        );

        \assert($received instanceof Request);

        return $received;
    }

    private CookieJar $jar;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->jar = new CookieJar();
    }

    public function testExposesJar(): void
    {
        $middleware = new CookieMiddleware($this->jar);

        self::assertSame($this->jar, $middleware->jar());
    }

    public function testAddsStoredCookieToRequest(): void
    {
        $this->jar->store(new Cookie('sid', 'abc', 'example.com', '/'));
        $handler = new MockHandler([new Response(200, 'OK', new Headers(), '', new Timing(), '')]);

        $sent = $this->respond($handler, $this->request());

        self::assertSame('sid=abc', $sent->headers()->first('Cookie'));
    }

    public function testDoesNotOverrideExistingCookieHeader(): void
    {
        $this->jar->store(new Cookie('sid', 'abc', 'example.com', '/'));
        $handler = new MockHandler([new Response(200, 'OK', new Headers(), '', new Timing(), '')]);

        $sent = $this->respond($handler, $this->request(new Headers(['Cookie' => 'manual=1'])));

        self::assertSame('manual=1', $sent->headers()->first('Cookie'));
    }

    public function testNoCookieHeaderWhenJarEmpty(): void
    {
        $handler = new MockHandler([new Response(200, 'OK', new Headers(), '', new Timing(), '')]);

        $sent = $this->respond($handler, $this->request());

        self::assertFalse($sent->headers()->has('Cookie'));
    }

    public function testStoresSetCookieFromResponse(): void
    {
        $response = new Response(200, 'OK', new Headers(['Set-Cookie' => 'new=1; Path=/']), '', new Timing(), '');
        $handler = new MockHandler([$response]);

        $this->respond($handler, $this->request());

        self::assertSame(1, $this->jar->count());
    }

    public function testIgnoresResponseWithoutSetCookie(): void
    {
        $handler = new MockHandler([new Response(200, 'OK', new Headers(), '', new Timing(), '')]);

        $this->respond($handler, $this->request());

        self::assertSame(0, $this->jar->count());
    }

    public function testDefaultJarWhenNotProvided(): void
    {
        self::assertSame(0, (new CookieMiddleware())->jar()->count());
    }
}
