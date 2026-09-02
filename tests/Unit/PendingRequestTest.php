<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Auth;
use CloudCastle\Curl\Body;
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Handler\MockHandler;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\HttpVersion;
use CloudCastle\Curl\PendingRequest;
use CloudCastle\Curl\Proxy;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Retry\Backoff;
use CloudCastle\Curl\Retry\RetryPolicy;
use CloudCastle\Curl\ShareHandle;
use CloudCastle\Curl\Timing;
use CloudCastle\Curl\Tls;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PendingRequest::class)]
final class PendingRequestTest extends TestCase
{
    private MockHandler $handler;

    private Client $client;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->handler = new MockHandler();
        $this->client = new Client($this->handler);
    }

    private function pending(): PendingRequest
    {
        return $this->client->request('https://example.com/path');
    }

    private function sentAfter(callable $configure): Request
    {
        $this->handler->append(new Response(200, 'OK', new Headers(), '', new Timing(), ''));
        $pending = $this->pending();
        $configure($pending);
        $pending->send();

        $request = $this->handler->lastRequest();
        \assert($request instanceof Request);

        return $request;
    }

    public function testDefaultMethodAndHeaders(): void
    {
        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r);

        self::assertSame('GET', $request->method());
        self::assertSame('cloud-castle/curl', $request->headers()->first('User-Agent'));
    }

    public function testWithMethodNormalises(): void
    {
        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withMethod('propfind'));

        self::assertSame('PROPFIND', $request->method());
    }

    public function testWithHeaderAndHeaders(): void
    {
        $request = $this->sentAfter(
            static fn (PendingRequest $r): PendingRequest => $r->withHeader('X-A', '1')->withHeaders(['X-B' => '2']),
        );

        self::assertSame('1', $request->headers()->first('X-A'));
        self::assertSame('2', $request->headers()->first('X-B'));
    }

    public function testWithQueryMergesIntoUri(): void
    {
        $request = $this->sentAfter(
            static fn (PendingRequest $r): PendingRequest => $r->withQuery(['a' => '1'])->withQuery(['b' => '2']),
        );

        self::assertStringContainsString('a=1', $request->uri()->query());
        self::assertStringContainsString('b=2', $request->uri()->query());
    }

    public function testWithRawJsonFormBodies(): void
    {
        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withRawBody('raw'));

        self::assertSame('raw', $request->body()->postFields());

        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withJson(['a' => 1]));

        self::assertSame('{"a":1}', $request->body()->postFields());

        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withJson(['a' => 1]));

        self::assertSame('application/json', $request->body()->contentType());

        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withForm(['a' => '1']));
        $form = $request->body()->postFields();

        self::assertIsString($form);
        self::assertStringContainsString('a=1', $form);
    }

    public function testWithBodyAndMultipart(): void
    {
        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withBody(Body::raw('x')));

        self::assertSame('x', $request->body()->postFields());

        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withMultipart(['a' => '1']));

        self::assertTrue($request->body()->isMultipart());
    }

    public function testWithFileUpload(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, 'data');

        try {
            $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withFile($path));

            self::assertSame($path, $request->body()->uploadFile());
        } finally {
            @unlink($path);
        }
    }

    public function testAuthVariants(): void
    {
        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withBearerToken('t'));

        self::assertSame('Bearer t', $request->auth()?->headerValue());

        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withBasicAuth('u', 'p'));

        self::assertSame(CURLAUTH_BASIC, $request->auth()?->curlMethod());

        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withDigestAuth('u', 'p'));

        self::assertSame(CURLAUTH_DIGEST, $request->auth()?->curlMethod());

        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withNtlmAuth('u', 'p'));

        self::assertSame(CURLAUTH_NTLM, $request->auth()?->curlMethod());

        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withAuth(Auth::bearer('t')));

        self::assertNotNull($request->auth());
    }

    public function testTimeoutOptions(): void
    {
        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withTimeout(3.0, 1.5));

        self::assertSame(3.0, $request->options()->timeout());
        self::assertSame(1.5, $request->options()->connectTimeout());
    }

    public function testRetryOptions(): void
    {
        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withRetries(4, new Backoff()));
        self::assertSame(4, $request->options()->retry()->maxRetries());

        $policy = new RetryPolicy(7);
        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withRetryPolicy($policy));

        self::assertSame(7, $request->options()->retry()->maxRetries());
    }

    public function testRedirectOptions(): void
    {
        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withRedirects(9));
        self::assertTrue($request->options()->followsRedirects());
        self::assertSame(9, $request->options()->maxRedirects());

        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withoutRedirects());

        self::assertFalse($request->options()->followsRedirects());
    }

    public function testTlsOptions(): void
    {
        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withTls(Tls::insecure()));

        self::assertFalse($request->options()->tls()->verifiesPeer());

        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withoutTlsVerification());

        self::assertFalse($request->options()->tls()->verifiesPeer());
    }

    public function testProxyHttpVersionAndNetworkOptions(): void
    {
        $proxy = new Proxy('p:1');
        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withProxy($proxy));

        self::assertSame($proxy, $request->options()->proxy());

        $request = $this->sentAfter(
            static fn (PendingRequest $r): PendingRequest => $r->withHttpVersion(HttpVersion::Http2),
        );

        self::assertSame(HttpVersion::Http2, $request->options()->httpVersion());

        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withoutDecompression());

        self::assertFalse($request->options()->decompresses());

        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withPrivateNetwork());

        self::assertTrue($request->options()->allowsPrivateNetwork());

        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withoutSsrfProtection());

        self::assertFalse($request->options()->ssrfProtection());

        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withMaxResponseSize(42));

        self::assertSame(42, $request->options()->maxResponseSize());

        $request = $this->sentAfter(
            static fn (PendingRequest $r): PendingRequest => $r->withIpVersion(CURL_IPRESOLVE_V4),
        );

        self::assertSame(CURL_IPRESOLVE_V4, $request->options()->forceIpVersion());
    }

    public function testShareOption(): void
    {
        $share = new ShareHandle();

        try {
            $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withShare($share));
            self::assertSame($share, $request->options()->share());
        } finally {
            $share->close();
        }
    }

    public function testTransferDirectives(): void
    {
        $progressSeen = [];
        $progress = static function (int $a, int $b, int $c, int $d) use (&$progressSeen): void {
            $progressSeen[] = [$a, $b, $c, $d];
        };
        $request = $this->sentAfter(
            static fn (PendingRequest $r): PendingRequest => $r
                ->withSink('/tmp/x')
                ->withProgress($progress)
                ->withResumeFrom(20),
        );

        self::assertSame('/tmp/x', $request->sink());
        self::assertSame($progress, $request->progress());
        self::assertSame(20, $request->resumeFrom());

        $progress(1, 2, 3, 4);
        self::assertSame([[1, 2, 3, 4]], $progressSeen);
    }

    public function testVerbsSetMethod(): void
    {
        $this->assertVerb(static fn (PendingRequest $r): Response => $r->get(), 'GET');
        $this->assertVerb(static fn (PendingRequest $r): Response => $r->post(), 'POST');
        $this->assertVerb(static fn (PendingRequest $r): Response => $r->put(), 'PUT');
        $this->assertVerb(static fn (PendingRequest $r): Response => $r->patch(), 'PATCH');
        $this->assertVerb(static fn (PendingRequest $r): Response => $r->delete(), 'DELETE');
        $this->assertVerb(static fn (PendingRequest $r): Response => $r->head(), 'HEAD');
        $this->assertVerb(static fn (PendingRequest $r): Response => $r->options(), 'OPTIONS');
    }

    /**
     * @param callable(PendingRequest): Response $verb
     */
    private function assertVerb(callable $verb, string $expected): void
    {
        $this->handler->append(new Response(200, 'OK', new Headers(), '', new Timing(), ''));
        $verb($this->client->request('https://example.com/'));
        $last = $this->handler->lastRequest();

        self::assertNotNull($last);
        self::assertSame($expected, $last->method());
    }

    public function testWithJsonUsesNoFlagsByDefault(): void
    {
        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withJson(['a' => '<b>']));

        self::assertSame('{"a":"<b>"}', $request->body()->postFields());
    }

    public function testWithRetriesUsesProvidedBackoff(): void
    {
        $backoff = new \CloudCastle\Curl\Retry\Backoff(baseDelay: 5.0, multiplier: 1.0, maxDelay: 100.0, jitter: false);
        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withRetries(3, $backoff));

        self::assertSame(5.0, $request->options()->retry()->delayFor(1));
    }

    public function testWithRedirectsDefaultsToFive(): void
    {
        $request = $this->sentAfter(static fn (PendingRequest $r): PendingRequest => $r->withRedirects());

        self::assertSame(5, $request->options()->maxRedirects());
    }

    public function testToCurlCommandRedactsByDefault(): void
    {
        $command = $this->client->request('https://example.com/')->withBearerToken('supersecret')->toCurlCommand();

        self::assertStringNotContainsString('supersecret', $command);
    }

    public function testBuildReturnsRequestWithoutSending(): void
    {
        $request = $this->pending()->withMethod('POST')->build();

        self::assertSame('POST', $request->method());
        self::assertSame([], $this->handler->received());
    }

    public function testToCurlCommand(): void
    {
        $command = $this->pending()->withHeader('X-A', '1')->toCurlCommand();

        self::assertStringStartsWith('curl', $command);
        self::assertStringContainsString('https://example.com/path', $command);
    }
}
