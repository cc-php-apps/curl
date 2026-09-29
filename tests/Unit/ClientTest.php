<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Client;
use CloudCastle\Curl\Cookie\CookieJar;
use CloudCastle\Curl\Exception\SsrfException;
use CloudCastle\Curl\Handler\MockHandler;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\RequestOptions;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\ShareHandle;
use CloudCastle\Curl\Tests\Support\CurlSimulator;
use CloudCastle\Curl\Tests\Support\SimulatedTestCase;
use CloudCastle\Curl\Tests\Support\SpyMiddleware;
use CloudCastle\Curl\Timing;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Client::class)]
final class ClientTest extends SimulatedTestCase
{
    public function testAccessorsDefaults(): void
    {
        $client = new Client();

        self::assertSame(30.0, $client->options()->timeout());
        self::assertSame('cloud-castle/curl', $client->headers()->first('User-Agent'));
    }

    public function testRequestReturnsBuilder(): void
    {
        $request = (new Client())->request('https://example.com/')->build();

        self::assertSame('https://example.com/', (string) $request->uri());
    }

    public function testPoolFactory(): void
    {
        self::assertSame(3, (new Client())->pool(3)->concurrency());
    }

    public function testPoolDefaultConcurrency(): void
    {
        self::assertSame(10, (new Client())->pool()->concurrency());
    }

    public function testCreateUsesProvidedOptions(): void
    {
        $client = Client::create((new RequestOptions())->with(timeout: 7.0));

        self::assertSame(7.0, $client->options()->timeout());
    }

    public function testCreateAddsDefaultShare(): void
    {
        $client = Client::create();

        self::assertInstanceOf(ShareHandle::class, $client->options()->share());
        self::assertSame(
            [CURL_LOCK_DATA_DNS, CURL_LOCK_DATA_SSL_SESSION, CURL_LOCK_DATA_CONNECT],
            CurlSimulator::shareData(),
        );
    }

    public function testCreateKeepsProvidedShare(): void
    {
        $share = new ShareHandle();
        $client = Client::create((new RequestOptions())->with(share: $share));

        self::assertSame($share, $client->options()->share());
    }

    public function testSendThroughEmptyStackReachesHandler(): void
    {
        $handler = new MockHandler([new Response(201, 'Created', new Headers(), '', new Timing(), '')]);
        $client = new Client($handler);

        $response = $client->send(new Request('GET', Uri::parse('https://x/')));

        self::assertSame(201, $response->status());
    }

    public function testCreateBuildsDefaultPipeline(): void
    {
        CurlSimulator::setDns(['93.184.216.34']);
        CurlSimulator::queueResponse(200, [], 'body');

        $response = Client::create()->request('https://example.com/')->get();

        self::assertSame(200, $response->status());
    }

    public function testCreatePipelineEnforcesSsrf(): void
    {
        CurlSimulator::setDns(['127.0.0.1']);

        $this->expectException(SsrfException::class);
        Client::create()->request('https://internal.test/')->get();
    }

    public function testCreateInsertsUserMiddlewareBeforeSsrf(): void
    {
        CurlSimulator::setDns(['93.184.216.34']);
        CurlSimulator::queueResponse(200, [], '');
        $spy = new SpyMiddleware();

        Client::create(null, $spy)->request('https://example.com/')->get();

        self::assertSame(1, $spy->calls);
    }

    public function testWithOptionsImmutable(): void
    {
        $client = new Client();
        $changed = $client->withOptions((new RequestOptions())->with(timeout: 1.0));

        self::assertNotSame($client, $changed);
        self::assertSame(1.0, $changed->options()->timeout());
        self::assertSame(30.0, $client->options()->timeout());
    }

    public function testWithDefaultHeader(): void
    {
        $client = (new Client())->withDefaultHeader('X-Env', 'prod');

        self::assertSame('prod', $client->headers()->first('X-Env'));
    }

    public function testWithHandlerSwaps(): void
    {
        $handler = new MockHandler([new Response(204, 'No Content', new Headers(), '', new Timing(), '')]);
        $client = (new Client())->withHandler($handler);

        self::assertSame(204, $client->send(new Request('GET', Uri::parse('https://x/')))->status());
    }

    public function testWithMiddlewareWraps(): void
    {
        $handler = new MockHandler([new Response(200, 'OK', new Headers(), '', new Timing(), '')]);
        $spy = new SpyMiddleware();

        (new Client($handler))->withMiddleware($spy)->send(new Request('GET', Uri::parse('https://x/')));

        self::assertSame(1, $spy->calls);
    }

    public function testWithCookieJarStoresResponseCookies(): void
    {
        $jar = new CookieJar();
        $response = new Response(200, 'OK', new Headers(['Set-Cookie' => 'sid=1; Path=/']), '', new Timing(), '');
        $handler = new MockHandler([$response]);
        $client = (new Client($handler))->withCookieJar($jar);

        $client->send(new Request('GET', Uri::parse('https://example.com/')));

        self::assertSame(1, $jar->count());
    }
}
