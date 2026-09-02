<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Client;
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\Handler\MockHandler;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Timing;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Curl::class)]
final class CurlTest extends TestCase
{
    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        Curl::reset();
    }

    #[\Override]
    protected function tearDown(): void
    {
        Curl::reset();
        parent::tearDown();
    }

    public function testClientLazilyCreatedAndCached(): void
    {
        $client = Curl::client();

        self::assertSame($client, Curl::client());
    }

    public function testUseReplacesClient(): void
    {
        $client = new Client(new MockHandler());
        Curl::use($client);

        self::assertSame($client, Curl::client());
    }

    public function testResetRestoresDefault(): void
    {
        $client = new Client(new MockHandler());
        Curl::use($client);
        Curl::reset();

        self::assertNotSame($client, Curl::client());
    }

    public function testRequestUsesSharedClient(): void
    {
        $handler = new MockHandler([new Response(200, 'OK', new Headers(), 'body', new Timing(), '')]);
        Curl::use(new Client($handler));

        self::assertSame('body', Curl::request('https://example.com/')->get()->body());
    }

    public function testPoolUsesSharedClient(): void
    {
        Curl::use(new Client(new MockHandler()));

        self::assertSame(5, Curl::pool(5)->concurrency());
    }

    public function testPoolDefaultConcurrency(): void
    {
        Curl::use(new Client(new MockHandler()));

        self::assertSame(10, Curl::pool()->concurrency());
    }
}
