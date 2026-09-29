<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\Exception\ResponseSizeException;
use CloudCastle\Curl\Handler\CurlConfigurator;
use CloudCastle\Curl\Handler\ExchangeOutcome;
use CloudCastle\Curl\Handler\PushAcceptor;
use CloudCastle\Curl\Handler\PushPromise;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Pool;
use CloudCastle\Curl\PoolResult;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\RequestOptions;
use CloudCastle\Curl\Tests\Support\CurlSimulator;
use CloudCastle\Curl\Tests\Support\SimulatedTestCase;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Pool::class)]
#[CoversClass(ExchangeOutcome::class)]
#[CoversClass(PushPromise::class)]
#[CoversClass(PushAcceptor::class)]
#[CoversClass(CurlConfigurator::class)]
final class ServerPushTest extends SimulatedTestCase
{
    private const PUSH = [
        ':method:GET',
        ':scheme:https',
        ':authority:example.com',
        ':path:/style.css?v=1',
        'accept:text/css',
        'x:1',
        'garbage',
        '',
        42,
    ];

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        CurlSimulator::setDns(['93.184.216.34']);
    }

    /**
     * @param non-empty-string $method
     */
    private function request(
        string $url = 'https://example.com/page',
        string $method = 'GET',
        ?RequestOptions $options = null,
    ): Request {
        return new Request($method, Uri::parse($url), new Headers(), null, null, $options ?? new RequestOptions());
    }

    /**
     * @param array<array-key, mixed> $push
     *
     * @return array<array-key, PoolResult>
     */
    private function sendWithPush(Pool $pool, Request $request, array $push): array
    {
        CurlSimulator::queuePush($push);

        return $pool->addRequest($request)->send();
    }

    private function body(PoolResult $result): string
    {
        return $result->responseOrThrow()->body();
    }

    public function testAcceptedPushIsReturnedAsSeparateResult(): void
    {
        $seen = [];
        $pool = (new Pool())->acceptServerPush(static function (string $url, array $headers) use (&$seen): bool {
            $seen[] = [$url, $headers];

            return true;
        });
        CurlSimulator::queueResponse(200, [], 'page');
        CurlSimulator::queueResponse(200, ['Content-Type' => 'text/css'], 'css');

        $results = $this->sendWithPush($pool, $this->request(), self::PUSH);

        self::assertSame([0, 'push:https://example.com/style.css?v=1'], array_keys($results));
        self::assertSame('page', $this->body($results[0]));
        self::assertSame('css', $this->body($results['push:https://example.com/style.css?v=1']));
        $css = $results['push:https://example.com/style.css?v=1']->responseOrThrow();
        self::assertSame('text/css', $css->header('Content-Type'));
        self::assertSame([[
            'https://example.com/style.css?v=1',
            [
                ':method' => 'GET',
                ':scheme' => 'https',
                ':authority' => 'example.com',
                ':path' => '/style.css?v=1',
                'accept' => 'text/css',
                'x' => '1',
            ],
        ]], $seen);
        self::assertSame([CURL_PUSH_OK], CurlSimulator::pushDecisions());
        self::assertSame(CURLPIPE_MULTIPLEX, CurlSimulator::multiOptions()[CURLMOPT_PIPELINING]);
        self::assertSame(2, CurlSimulator::multiRemoved());
    }

    public function testDefaultFilterAcceptsSameOriginPush(): void
    {
        $results = $this->sendWithPush((new Pool())->acceptServerPush(), $this->request(), self::PUSH);

        self::assertCount(2, $results);
        self::assertSame([CURL_PUSH_OK], CurlSimulator::pushDecisions());
    }

    public function testFilterCanDenyPush(): void
    {
        $pool = (new Pool())->acceptServerPush(static fn (): bool => false);

        $results = $this->sendWithPush($pool, $this->request(), self::PUSH);

        self::assertSame([0], array_keys($results));
        self::assertSame([CURL_PUSH_DENY], CurlSimulator::pushDecisions());
    }

    public function testForeignOriginIsDeniedWithoutAskingFilter(): void
    {
        $asked = false;
        $pool = (new Pool())->acceptServerPush(static function () use (&$asked): bool {
            $asked = true;

            return true;
        });
        $push = [':scheme:https', ':authority:evil.example', ':path:/x'];

        $results = $this->sendWithPush($pool, $this->request(), $push);

        self::assertSame([0], array_keys($results));
        self::assertSame([CURL_PUSH_DENY], CurlSimulator::pushDecisions());
        self::assertFalse($asked);
    }

    public function testPromiseWithoutPathIsDenied(): void
    {
        $push = [':scheme:https', ':authority:example.com'];

        $this->sendWithPush((new Pool())->acceptServerPush(), $this->request(), $push);

        self::assertSame([CURL_PUSH_DENY], CurlSimulator::pushDecisions());
    }

    public function testOriginIncludesExplicitPort(): void
    {
        $parent = $this->request('https://example.com:8443/page');
        $same = [':scheme:https', ':authority:example.com:8443', ':path:/a'];
        $other = [':scheme:https', ':authority:example.com', ':path:/b'];
        CurlSimulator::queuePush($other);

        $results = $this->sendWithPush((new Pool())->acceptServerPush(), $parent, $same);

        self::assertSame([0, 'push:https://example.com:8443/a'], array_keys($results));
        self::assertSame([CURL_PUSH_DENY, CURL_PUSH_OK], CurlSimulator::pushDecisions());
    }

    public function testPushIsDisabledByDefault(): void
    {
        $results = $this->sendWithPush(new Pool(), $this->request(), self::PUSH);

        self::assertSame([0], array_keys($results));
        self::assertSame([], CurlSimulator::multiOptions());
        self::assertSame([], CurlSimulator::pushDecisions());
    }

    public function testPushForUnknownParentIsDenied(): void
    {
        $pool = (new Pool())->acceptServerPush();
        $this->sendWithPush($pool, $this->request(), []);
        $callback = CurlSimulator::multiOptions()[CURLMOPT_PUSHFUNCTION];
        self::assertIsCallable($callback);

        self::assertSame(CURL_PUSH_DENY, $callback(\curl_init(), \curl_init(), self::PUSH));
    }

    public function testFailedPushReportsGetMethod(): void
    {
        CurlSimulator::queueResponse(200, [], 'ok');
        CurlSimulator::queueError(CURLE_COULDNT_CONNECT, 'refused');

        $results = $this->sendWithPush(
            (new Pool())->acceptServerPush(),
            $this->request(method: 'POST'),
            self::PUSH,
        );

        $error = $results['push:https://example.com/style.css?v=1']->error();
        self::assertInstanceOf(NetworkException::class, $error);
        self::assertStringContainsString('GET https://example.com/style.css?v=1', $error->getMessage());
    }

    public function testPushInheritsResponseSizeLimit(): void
    {
        CurlSimulator::queueResponse(200, [], 'ok');
        CurlSimulator::queueResponse(200, [], 'too long body');

        $results = $this->sendWithPush(
            (new Pool())->acceptServerPush(),
            $this->request(options: (new RequestOptions())->with(maxResponseSize: 4)),
            self::PUSH,
        );

        self::assertSame('ok', $this->body($results[0]));
        self::assertInstanceOf(
            ResponseSizeException::class,
            $results['push:https://example.com/style.css?v=1']->error(),
        );
    }
}
