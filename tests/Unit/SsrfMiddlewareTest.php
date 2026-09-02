<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\SsrfException;
use CloudCastle\Curl\Handler\MockHandler;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Middleware\SsrfMiddleware;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\RequestOptions;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Tests\Support\CurlSimulator;
use CloudCastle\Curl\Tests\Support\SimulatedTestCase;
use CloudCastle\Curl\Timing;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(SsrfMiddleware::class)]
final class SsrfMiddlewareTest extends SimulatedTestCase
{
    private function ok(): Response
    {
        return new Response(200, 'OK', new Headers(), '', new Timing(), '');
    }

    private function request(?RequestOptions $options = null): Request
    {
        return new Request(
            'GET',
            Uri::parse('https://example.com/'),
            new Headers(),
            null,
            null,
            $options ?? new RequestOptions(),
        );
    }

    public function testPassesAllowedRequest(): void
    {
        CurlSimulator::setDns(['93.184.216.34']);
        $handler = new MockHandler([$this->ok()]);

        $response = (new SsrfMiddleware())->process(
            $this->request(),
            static fn (Request $r): Response => $handler->handle($r),
        );

        self::assertSame(200, $response->status());
    }

    public function testBlocksPrivateRequest(): void
    {
        CurlSimulator::setDns(['127.0.0.1']);
        $handler = new MockHandler([$this->ok()]);

        $this->expectException(SsrfException::class);
        (new SsrfMiddleware())->process($this->request(), static fn (Request $r): Response => $handler->handle($r));
    }

    public function testSkipsCheckWhenProtectionDisabled(): void
    {
        CurlSimulator::setDns(['127.0.0.1']);
        $handler = new MockHandler([$this->ok()]);
        $options = (new RequestOptions())->with(ssrfProtection: false);

        $response = (new SsrfMiddleware())->process(
            $this->request($options),
            static fn (Request $r): Response => $handler->handle($r),
        );

        self::assertSame(200, $response->status());
    }

    public function testAllowsPrivateWhenConfigured(): void
    {
        CurlSimulator::setDns(['10.0.0.1']);
        $handler = new MockHandler([$this->ok()]);
        $options = (new RequestOptions())->with(allowPrivateNetwork: true);

        $response = (new SsrfMiddleware())->process(
            $this->request($options),
            static fn (Request $r): Response => $handler->handle($r),
        );

        self::assertSame(200, $response->status());
    }
}
