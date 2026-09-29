<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Body;
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\Exception\TimeoutException;
use CloudCastle\Curl\Handler\CurlHandler;
use CloudCastle\Curl\Handler\CurlOptionsBuilder;
use CloudCastle\Curl\Handler\MockHandler;
use CloudCastle\Curl\Handler\ResponseAccumulator;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Middleware\RedirectMiddleware;
use CloudCastle\Curl\Middleware\RetryMiddleware;
use CloudCastle\Curl\MiddlewareStack;
use CloudCastle\Curl\PendingRequest;
use CloudCastle\Curl\Pool;
use CloudCastle\Curl\Proxy;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\RequestOptions;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Retry\RetryPolicy;
use CloudCastle\Curl\Tests\Support\CurlSimulator;
use CloudCastle\Curl\Tests\Support\SimulatedTestCase;
use CloudCastle\Curl\Tuning;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Client::class)]
#[CoversClass(PendingRequest::class)]
#[CoversClass(Request::class)]
#[CoversClass(RequestOptions::class)]
#[CoversClass(Proxy::class)]
#[CoversClass(CurlOptionsBuilder::class)]
#[CoversClass(CurlHandler::class)]
#[CoversClass(ResponseAccumulator::class)]
#[CoversClass(Pool::class)]
#[CoversClass(RedirectMiddleware::class)]
#[CoversClass(RetryPolicy::class)]
#[CoversClass(RetryMiddleware::class)]
final class CoreExtrasTest extends SimulatedTestCase
{
    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        CurlSimulator::setDns(['93.184.216.34']);
    }

    private static function ok(string $body = 'ok'): Response
    {
        return new Response(200, 'OK', new Headers(), $body);
    }

    public function testBaseUriAndTemplates(): void
    {
        $mock = new MockHandler([self::ok(), self::ok(), self::ok()]);
        $client = (new Client($mock))->withBaseUri('https://api.example/v1/');

        self::assertSame('https://api.example/v1/', (string) $client->baseUri());
        self::assertNull((new Client())->baseUri());

        $client->request('users/{id}{?fields*}', ['id' => 7, 'fields' => ['a', 'b']])->send();
        $client->request('/root')->send();
        $client->request('https://other.example/{x}', ['x' => 'y z'])->send();

        $uris = array_map(static fn (Request $request): string => (string) $request->uri(), $mock->received());
        self::assertSame([
            'https://api.example/v1/users/7?fields=a&fields=b',
            'https://api.example/root',
            'https://other.example/y%20z',
        ], $uris);
    }

    public function testTemplateBracesWithoutVariablesAreKept(): void
    {
        $request = (new Client())->request('https://example.com/{literal}')->build();

        self::assertStringContainsString('literal', (string) $request->uri());
    }

    public function testBaseUriSurvivesCopies(): void
    {
        $client = (new Client())->withBaseUri('https://base.example/');

        foreach (
            [
            $client->withOptions(new RequestOptions()),
            $client->withDefaultHeader('X', 'y'),
            $client->withMiddleware(new RetryMiddleware()),
            $client->withCookieJar(new \CloudCastle\Curl\Cookie\CookieJar()),
            $client->withHandler(new MockHandler()),
            ] as $copy
        ) {
            self::assertSame('https://base.example/', (string) $copy->baseUri());
        }
    }

    public function testSendAsyncIsLazy(): void
    {
        $mock = new MockHandler([self::ok('async')]);
        $client = new Client($mock);
        $promise = $client->sendAsync($client->request('https://example.com/')->build());

        self::assertSame([], $mock->received());

        $response = $promise->wait();
        self::assertInstanceOf(Response::class, $response);
        self::assertSame('async', $response->body());
    }

    public function testOnHeadersCanAbortBeforeBody(): void
    {
        CurlSimulator::queueResponse(200, ['Content-Length' => '999999'], 'huge body');
        $seen = [];
        $chunks = [];

        $response = (new Client())->request('https://example.com/big')
            ->withSink(
                static function (string $chunk) use (&$chunks): void {
                    $chunks[] = $chunk;
                },
                static function (int $status, Headers $headers) use (&$seen): bool {
                    $seen = [$status, $headers->line('Content-Length')];

                    return false;
                },
            )
            ->send();

        self::assertSame([200, '999999'], $seen);
        self::assertSame([], $chunks);
        self::assertSame(200, $response->status());
        self::assertSame('999999', $response->header('Content-Length'));
    }

    public function testOnHeadersAcceptingContinuesAndSkipsInformational(): void
    {
        CurlSimulator::queueRaw(
            ["HTTP/1.1 100 Continue\r\n", "\r\n", "HTTP/1.1 201 Created\r\n", "X: y\r\n", "\r\n"],
            'payload',
        );
        $statuses = [];
        $chunks = [];

        (new Client())->request('https://example.com/')
            ->withSink(
                static function (string $chunk) use (&$chunks): void {
                    $chunks[] = $chunk;
                },
                static function (int $status) use (&$statuses): void {
                    $statuses[] = $status;
                },
            )
            ->send();

        self::assertSame([201], $statuses);
        self::assertSame(['payload'], $chunks);
    }

    public function testChunkSinkReturningFalseAbortsWithoutError(): void
    {
        CurlSimulator::queueResponse(200, [], 'data');
        $calls = 0;

        $response = (new Client())->request('https://example.com/')
            ->withSink(static function () use (&$calls): bool {
                ++$calls;

                return false;
            })
            ->send();

        self::assertSame(1, $calls);
        self::assertSame(200, $response->status());
    }

    public function testRealNetworkErrorStillThrowsWithSink(): void
    {
        CurlSimulator::queueError(CURLE_COULDNT_CONNECT, 'refused');

        $this->expectException(NetworkException::class);
        (new Client())->request('https://example.com/')->withSink(static fn (): bool => true)->send();
    }

    public function testAccumulatorAbortFlags(): void
    {
        $accumulator = new ResponseAccumulator(100, null, false, static fn (): bool => false);

        self::assertFalse($accumulator->aborted());
        self::assertSame(17, $accumulator->pushHeader("HTTP/1.1 200 OK\r\n"));
        self::assertSame(0, $accumulator->pushHeader("\r\n"));
        self::assertTrue($accumulator->aborted());

        $plain = new ResponseAccumulator(100);
        self::assertSame(2, $plain->pushHeader("\r\n"));
        self::assertFalse($plain->aborted());

        $sink = new ResponseAccumulator(100, static fn (): bool => false);
        self::assertSame(-1, $sink->pushBody('abc'));
        self::assertTrue($sink->aborted());

        $accepting = new ResponseAccumulator(100, static fn (): ?bool => null);
        self::assertSame(3, $accepting->pushBody('abc'));
        self::assertFalse($accepting->aborted());
    }

    public function testRequestCarriesOnHeaders(): void
    {
        $callback = static fn (): bool => true;
        $request = new Request('GET', Uri::parse('https://example.com/'), onHeaders: $callback);

        self::assertSame($callback, $request->onHeaders());
        self::assertSame($callback, $request->withMethod('POST')->onHeaders());
        self::assertNull((new Request('GET', Uri::parse('https://example.com/')))->onHeaders());
    }

    public function testTuningIsAppliedToCurlOptions(): void
    {
        $tuning = new Tuning(interface: 'lo', expectContinue: false, curlOptions: [CURLOPT_BUFFERSIZE => 2048]);
        $options = (new RequestOptions())->with(tuning: $tuning);

        self::assertSame($tuning, $options->tuning());
        self::assertSame($tuning, $options->with(timeout: 1.0)->tuning());

        $request = new Request(
            'POST',
            Uri::parse('https://example.com/'),
            new Headers(),
            Body::raw('x'),
            null,
            $options,
        );
        $curl = (new CurlOptionsBuilder())->build($request);

        self::assertSame('lo', $curl[CURLOPT_INTERFACE]);
        self::assertSame(2048, $curl[CURLOPT_BUFFERSIZE]);
        $headers = $curl[CURLOPT_HTTPHEADER];
        self::assertIsArray($headers);
        self::assertContains('Expect:', $headers);
    }

    public function testExpectHeaderRespectsExplicitValueAndDefault(): void
    {
        $noContinue = (new RequestOptions())->with(tuning: new Tuning(expectContinue: false));
        $explicit = new Request(
            'POST',
            Uri::parse('https://example.com/'),
            new Headers(['Expect' => '100-continue']),
            null,
            null,
            $noContinue,
        );
        $default = new Request('POST', Uri::parse('https://example.com/'));

        foreach ([$explicit, $default] as $request) {
            $headers = (new CurlOptionsBuilder())->build($request)[CURLOPT_HTTPHEADER];
            self::assertIsArray($headers);
            self::assertNotContains('Expect:', $headers);
        }
    }

    public function testNoProxyOption(): void
    {
        $proxy = new Proxy('http://proxy:3128', noProxy: 'localhost,.internal');
        $options = (new RequestOptions())->with(proxy: $proxy);
        $curl = (new CurlOptionsBuilder())->build(
            new Request('GET', Uri::parse('https://example.com/'), options: $options),
        );

        self::assertSame('localhost,.internal', $proxy->noProxy());
        self::assertNull((new Proxy('http://proxy:3128'))->noProxy());
        self::assertSame('localhost,.internal', $curl[CURLOPT_NOPROXY]);

        $plain = (new CurlOptionsBuilder())->build(
            new Request(
                'GET',
                Uri::parse('https://example.com/'),
                options: (new RequestOptions())->with(proxy: new Proxy('http://p:1')),
            ),
        );
        self::assertArrayNotHasKey(CURLOPT_NOPROXY, $plain);
    }

    public function testHandlerDelayAndInfo(): void
    {
        CurlSimulator::queueResponse(200, [], 'x', ['primary_ip' => '93.184.216.34', 'url' => 'https://example.com/']);
        $options = (new RequestOptions())->with(tuning: new Tuning(delay: 0.0000015));

        $response = (new CurlHandler())->handle(
            new Request('GET', Uri::parse('https://example.com/'), options: $options),
        );

        self::assertSame([2], CurlSimulator::sleeps());
        self::assertSame('93.184.216.34', $response->info()['primary_ip'] ?? null);

        CurlSimulator::queueResponse(200);
        (new CurlHandler())->handle(new Request('GET', Uri::parse('https://example.com/')));
        self::assertSame([2], CurlSimulator::sleeps());

        CurlSimulator::queueResponse(200);
        $rounded = (new RequestOptions())->with(tuning: new Tuning(delay: 0.0000012));
        (new CurlHandler())->handle(new Request('GET', Uri::parse('https://example.com/'), options: $rounded));
        self::assertSame([2, 1], CurlSimulator::sleeps());
    }

    public function testPoolStreamYieldsAndReleasesOnBreak(): void
    {
        for ($i = 0; $i < 3; ++$i) {
            CurlSimulator::queueResponse(200, [], 'r' . $i);
        }

        $pool = new Pool(1);
        $upload = (string) tempnam(sys_get_temp_dir(), 'up');
        $sink = (string) tempnam(sys_get_temp_dir(), 'sink');
        file_put_contents($upload, 'payload');

        $pool->add('a', new Request('GET', Uri::parse('https://example.com/a')));
        $pool->add(
            'b',
            new Request('PUT', Uri::parse('https://example.com/b'), body: Body::fromFile($upload), sink: $sink),
        );
        $pool->add('c', new Request('GET', Uri::parse('https://example.com/c')));

        $seen = [];

        foreach ($pool->stream() as $key => $result) {
            $seen[$key] = $result->responseOrThrow()->body();

            break;
        }

        self::assertSame(['a' => 'r0'], $seen);
        self::assertSame(2, CurlSimulator::multiRemoved());
        self::assertSame(2, CurlSimulator::openResources());
        self::assertTrue(CurlSimulator::resourcesBalanced());
        unlink($upload);
        unlink($sink);
        self::assertSame([], iterator_to_array($pool->stream()));
    }

    public function testPoolAbortedTransferIsFulfilled(): void
    {
        CurlSimulator::queueResponse(200, [], 'body');
        $pool = new Pool();
        $pool->add('x', new Request('GET', Uri::parse('https://example.com/'), sink: static fn (): bool => false));

        $results = $pool->send();

        self::assertSame(200, $results['x']->responseOrThrow()->status());
    }

    public function testPoolPassesOnHeadersAndInfo(): void
    {
        CurlSimulator::queueResponse(200, [], 'body', ['primary_port' => 443]);
        $pool = new Pool();
        $statuses = [];
        $pool->add('x', new Request(
            'GET',
            Uri::parse('https://example.com/'),
            sink: static fn (): bool => true,
            onHeaders: static function (int $status) use (&$statuses): void {
                $statuses[] = $status;
            },
        ));

        $response = $pool->send()['x']->responseOrThrow();

        self::assertSame([200], $statuses);
        self::assertSame(443, $response->info()['primary_port'] ?? null);
    }

    public function testRedirectHistoryAndCallback(): void
    {
        $mock = new MockHandler([
            new Response(302, '', new Headers(['Location' => '/step']), ''),
            new Response(301, '', new Headers(['Location' => 'https://other.example/final']), ''),
            self::ok(),
        ]);
        $calls = [];
        $middleware = new RedirectMiddleware(
            onRedirect: static function (Request $from, Response $response, Uri $to) use (&$calls): void {
                $calls[] = sprintf('%s %d %s', $from->uri(), $response->status(), $to);
            },
        );

        $response = $middleware->process(
            new Request('GET', Uri::parse('https://example.com/start')),
            $mock->handle(...),
        );

        self::assertSame(['https://example.com/step', 'https://other.example/final'], $response->redirects());
        self::assertSame([
            'https://example.com/start 302 https://example.com/step',
            'https://example.com/step 301 https://other.example/final',
        ], $calls);
        self::assertSame(
            [],
            (new RedirectMiddleware())->process(
                new Request('GET', Uri::parse('https://e.example/')),
                static fn (): Response => self::ok(),
            )->redirects(),
        );
    }

    public function testStrictRedirectsKeepMethodFor301And302(): void
    {
        foreach ([301 => 'POST', 302 => 'POST', 303 => 'GET', 307 => 'POST'] as $status => $expected) {
            $mock = new MockHandler([new Response($status, '', new Headers(['Location' => '/n']), ''), self::ok()]);
            (new RedirectMiddleware(true))->process(
                new Request('POST', Uri::parse('https://example.com/'), body: Body::raw('x')),
                $mock->handle(...),
            );

            self::assertSame($expected, $mock->lastRequest()?->method(), 'status ' . $status);
        }

        $mock = new MockHandler([new Response(302, '', new Headers(['Location' => '/n']), ''), self::ok()]);
        (new RedirectMiddleware())->process(
            new Request('POST', Uri::parse('https://example.com/'), body: Body::raw('x')),
            $mock->handle(...),
        );
        self::assertSame('GET', $mock->lastRequest()?->method());
    }

    public function testRetryDeciderOverridesDefaults(): void
    {
        $decisions = [];
        $policy = new RetryPolicy(
            2,
            decider: static function (
                Request $request,
                ?Response $response,
                ?\Throwable $error,
                int $attempt,
            ) use (&$decisions): bool {
                $decisions[] = [$response?->status(), $error?->getMessage(), $attempt];

                return $response?->status() === 418;
            },
        );
        $request = new Request(
            'GET',
            Uri::parse('https://example.com/'),
            options: (new RequestOptions())->with(retry: $policy),
        );
        $mock = new MockHandler([new Response(418, '', new Headers(), ''), new NetworkException('net'), self::ok()]);
        $sleeps = [];
        $middleware = new RetryMiddleware(static function (float $seconds) use (&$sleeps): void {
            $sleeps[] = $seconds;
        });

        try {
            $middleware->process($request, $mock->handle(...));
            self::fail('Ожидалось исключение');
        } catch (NetworkException $e) {
            self::assertSame('net', $e->getMessage());
        }

        self::assertSame([[418, null, 1], [null, 'net', 2]], $decisions);
        self::assertCount(1, $sleeps);
    }

    public function testShouldRetryDefaults(): void
    {
        $request = new Request('GET', Uri::parse('https://example.com/'));
        $policy = new RetryPolicy(3, retryOnNetworkError: false, retryOnTimeout: true);
        $inverse = new RetryPolicy(3, retryOnNetworkError: true, retryOnTimeout: false);

        self::assertTrue($policy->shouldRetry($request, new Response(503, '', new Headers(), ''), null, 1));
        self::assertFalse($policy->shouldRetry($request, new Response(404, '', new Headers(), ''), null, 1));
        self::assertTrue($policy->shouldRetry($request, null, new TimeoutException('t'), 1));
        self::assertFalse($policy->shouldRetry($request, null, new NetworkException('n'), 1));
        self::assertFalse($inverse->shouldRetry($request, null, new TimeoutException('t'), 1));
        self::assertTrue($inverse->shouldRetry($request, null, new NetworkException('n'), 1));
    }

    public function testClientCreateUsesPipeline(): void
    {
        $client = new Client(new MockHandler([self::ok('piped')]), new MiddlewareStack());

        self::assertSame('piped', $client->request('https://example.com/')->send()->body());
    }
}
