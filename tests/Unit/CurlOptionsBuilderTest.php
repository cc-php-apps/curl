<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Auth;
use CloudCastle\Curl\Body;
use CloudCastle\Curl\Handler\CurlOptionsBuilder;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\HttpVersion;
use CloudCastle\Curl\Proxy;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\RequestOptions;
use CloudCastle\Curl\Tls;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CurlOptionsBuilder::class)]
final class CurlOptionsBuilderTest extends TestCase
{
    private CurlOptionsBuilder $builder;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->builder = new CurlOptionsBuilder();
    }

    /**
     * @param non-empty-string $method
     * @param array<string, string|list<string>> $headers
     */
    private function request(
        string $method = 'GET',
        ?Body $body = null,
        ?Auth $auth = null,
        ?RequestOptions $options = null,
        array $headers = [],
    ): Request {
        return new Request(
            $method,
            Uri::parse('https://example.com/p'),
            new Headers($headers),
            $body,
            $auth,
            $options ?? new RequestOptions(),
        );
    }

    public function testLargeReceiveBufferOnlyForStreamedBodies(): void
    {
        $streamed = new Request(
            'GET',
            Uri::parse('https://example.com/p'),
            new Headers(),
            null,
            null,
            new RequestOptions(),
            sys_get_temp_dir() . '/sink.bin',
        );

        self::assertSame(262_144, $this->builder->build($streamed)[CURLOPT_BUFFERSIZE]);
        self::assertArrayNotHasKey(CURLOPT_BUFFERSIZE, $this->builder->build($this->request()));
    }

    public function testBasics(): void
    {
        $options = $this->builder->build($this->request());

        self::assertSame('https://example.com/p', $options[CURLOPT_URL]);
        self::assertSame('GET', $options[CURLOPT_CUSTOMREQUEST]);
        self::assertFalse($options[CURLOPT_FOLLOWLOCATION]);
        self::assertFalse($options[CURLOPT_HEADER]);
        self::assertTrue($options[CURLOPT_RETURNTRANSFER]);
        self::assertTrue($options[CURLOPT_NOSIGNAL]);
        self::assertArrayNotHasKey(CURLOPT_NOBODY, $options);
    }

    public function testTimeoutMsRoundsUp(): void
    {
        $requestOptions = (new RequestOptions())->with(timeout: 0.0015, connectTimeout: 0.0014);
        $options = $this->builder->build($this->request('GET', null, null, $requestOptions));

        self::assertSame(2, $options[CURLOPT_TIMEOUT_MS]);
        self::assertSame(1, $options[CURLOPT_CONNECTTIMEOUT_MS]);
    }

    public function testTimeoutMsRoundsDown(): void
    {
        $requestOptions = (new RequestOptions())->with(timeout: 0.0014, connectTimeout: 0.0016);
        $options = $this->builder->build($this->request('GET', null, null, $requestOptions));

        self::assertSame(1, $options[CURLOPT_TIMEOUT_MS]);
        self::assertSame(2, $options[CURLOPT_CONNECTTIMEOUT_MS]);
    }

    public function testHeadSetsNoBody(): void
    {
        $options = $this->builder->build($this->request('HEAD'));

        self::assertTrue($options[CURLOPT_NOBODY]);
    }

    /**
     * @return array<array-key, mixed> строки заголовков `CURLOPT_HTTPHEADER`
     */
    private function headerLines(Request $request): array
    {
        $lines = $this->builder->build($request)[CURLOPT_HTTPHEADER];
        self::assertIsArray($lines);

        return $lines;
    }

    public function testContentTypeFromBodyAdded(): void
    {
        $lines = $this->headerLines($this->request('POST', Body::json(['a' => 1])));

        self::assertContains('Content-Type: application/json', $lines);
    }

    public function testExplicitContentTypeNotOverridden(): void
    {
        $lines = $this->headerLines($this->request(
            'POST',
            Body::json(['a' => 1]),
            null,
            null,
            ['Content-Type' => 'application/custom'],
        ));

        self::assertContains('Content-Type: application/custom', $lines);
        self::assertNotContains('Content-Type: application/json', $lines);
    }

    public function testBearerHeaderAdded(): void
    {
        $lines = $this->headerLines($this->request('GET', null, Auth::bearer('tok')));

        self::assertContains('Authorization: Bearer tok', $lines);
    }

    public function testBearerNotAddedWhenAuthorizationPresent(): void
    {
        $lines = $this->headerLines($this->request(
            'GET',
            null,
            Auth::bearer('tok'),
            null,
            ['Authorization' => 'Custom x'],
        ));

        self::assertContains('Authorization: Custom x', $lines);
        self::assertNotContains('Authorization: Bearer tok', $lines);
    }

    public function testBasicAuthUsesCurlOptions(): void
    {
        $options = $this->builder->build($this->request('GET', null, Auth::basic('u', 'p')));

        self::assertSame(CURLAUTH_BASIC, $options[CURLOPT_HTTPAUTH]);
        self::assertSame('u:p', $options[CURLOPT_USERPWD]);
    }

    public function testBearerDoesNotSetUserpwd(): void
    {
        $options = $this->builder->build($this->request('GET', null, Auth::bearer('tok')));

        self::assertArrayNotHasKey(CURLOPT_USERPWD, $options);
    }

    public function testBodyPostFields(): void
    {
        $options = $this->builder->build($this->request('POST', Body::raw('payload')));

        self::assertSame('payload', $options[CURLOPT_POSTFIELDS]);
    }

    public function testUploadBodySkipsPostFields(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, 'data');

        try {
            $options = $this->builder->build($this->request('PUT', Body::fromFile($path)));

            self::assertArrayNotHasKey(CURLOPT_POSTFIELDS, $options);
        } finally {
            @unlink($path);
        }
    }

    public function testNoneBodySkipsPostFields(): void
    {
        $options = $this->builder->build($this->request('GET'));

        self::assertArrayNotHasKey(CURLOPT_POSTFIELDS, $options);
    }

    public function testTlsOptions(): void
    {
        $tls = new Tls(true, true, '/ca.pem', '/ca', '/cert', '/key', 'kp', 'pin', 6);
        $options = $this->builder->build($this->request('GET', null, null, (new RequestOptions())->with(tls: $tls)));

        self::assertTrue($options[CURLOPT_SSL_VERIFYPEER]);
        self::assertSame(2, $options[CURLOPT_SSL_VERIFYHOST]);
        self::assertSame('/ca.pem', $options[CURLOPT_CAINFO]);
        self::assertSame('/ca', $options[CURLOPT_CAPATH]);
        self::assertSame('/cert', $options[CURLOPT_SSLCERT]);
        self::assertSame('/key', $options[CURLOPT_SSLKEY]);
        self::assertSame('kp', $options[CURLOPT_SSLKEYPASSWD]);
        self::assertSame('pin', $options[CURLOPT_PINNEDPUBLICKEY]);
        self::assertSame(6, $options[CURLOPT_SSLVERSION]);
    }

    public function testInsecureTlsVerifyHostZero(): void
    {
        $requestOptions = (new RequestOptions())->with(tls: Tls::insecure());
        $options = $this->builder->build($this->request('GET', null, null, $requestOptions));

        self::assertFalse($options[CURLOPT_SSL_VERIFYPEER]);
        self::assertSame(0, $options[CURLOPT_SSL_VERIFYHOST]);
    }

    public function testTransferOptions(): void
    {
        $options = $this->builder->build($this->request('GET', null, null, (new RequestOptions())->with(
            timeout: 2.5,
            connectTimeout: 1.0,
            httpVersion: HttpVersion::Http2,
            forceIpVersion: CURL_IPRESOLVE_V4,
        )));

        self::assertSame(2500, $options[CURLOPT_TIMEOUT_MS]);
        self::assertSame(1000, $options[CURLOPT_CONNECTTIMEOUT_MS]);
        self::assertSame(HttpVersion::Http2->curlValue(), $options[CURLOPT_HTTP_VERSION]);
        self::assertSame('', $options[CURLOPT_ACCEPT_ENCODING]);
        self::assertSame(CURL_IPRESOLVE_V4, $options[CURLOPT_IPRESOLVE]);
        self::assertSame(1, $options[CURLOPT_TCP_KEEPALIVE]);
    }

    public function testTcpKeepAliveEnabledByDefault(): void
    {
        $options = $this->builder->build($this->request());

        self::assertSame(1, $options[CURLOPT_TCP_KEEPALIVE]);
    }

    public function testResolveOptionFromOptions(): void
    {
        $requestOptions = (new RequestOptions())->with(resolve: ['example.com:443:93.184.216.34']);
        $options = $this->builder->build($this->request('GET', null, null, $requestOptions));

        self::assertSame(['example.com:443:93.184.216.34'], $options[CURLOPT_RESOLVE]);
    }

    public function testNoResolveByDefault(): void
    {
        $options = $this->builder->build($this->request());

        self::assertArrayNotHasKey(CURLOPT_RESOLVE, $options);
    }

    public function testDecompressionDisabled(): void
    {
        $requestOptions = (new RequestOptions())->with(decompress: false);
        $options = $this->builder->build($this->request('GET', null, null, $requestOptions));

        self::assertArrayNotHasKey(CURLOPT_ACCEPT_ENCODING, $options);
    }

    public function testNoIpResolveByDefault(): void
    {
        $options = $this->builder->build($this->request());

        self::assertArrayNotHasKey(CURLOPT_IPRESOLVE, $options);
    }

    public function testProxyOptions(): void
    {
        $proxy = new Proxy('proxy:8080', CURLPROXY_HTTP, 'u', 'p', true);
        $requestOptions = (new RequestOptions())->with(proxy: $proxy);
        $options = $this->builder->build($this->request('GET', null, null, $requestOptions));

        self::assertSame('proxy:8080', $options[CURLOPT_PROXY]);
        self::assertTrue($options[CURLOPT_HTTPPROXYTUNNEL]);
        self::assertSame(CURLPROXY_HTTP, $options[CURLOPT_PROXYTYPE]);
        self::assertSame('u:p', $options[CURLOPT_PROXYUSERPWD]);
    }

    public function testProxyWithoutTypeOrCredentials(): void
    {
        $requestOptions = (new RequestOptions())->with(proxy: new Proxy('proxy:8080'));
        $options = $this->builder->build($this->request('GET', null, null, $requestOptions));

        self::assertSame('proxy:8080', $options[CURLOPT_PROXY]);
        self::assertArrayNotHasKey(CURLOPT_PROXYTYPE, $options);
        self::assertArrayNotHasKey(CURLOPT_PROXYUSERPWD, $options);
    }

    public function testNoProxyByDefault(): void
    {
        self::assertArrayNotHasKey(CURLOPT_PROXY, $this->builder->build($this->request()));
    }

    public function testResumeOption(): void
    {
        $request = new Request(
            'GET',
            Uri::parse('https://x/'),
            new Headers(),
            null,
            null,
            new RequestOptions(),
            null,
            null,
            500,
        );
        $options = $this->builder->build($request);

        self::assertSame(500, $options[CURLOPT_RESUME_FROM]);
    }

    public function testNoResumeByDefault(): void
    {
        self::assertArrayNotHasKey(CURLOPT_RESUME_FROM, $this->builder->build($this->request()));
    }

    public function testShareOption(): void
    {
        $share = new \CloudCastle\Curl\ShareHandle();

        try {
            $requestOptions = (new RequestOptions())->with(share: $share);
            $options = $this->builder->build($this->request('GET', null, null, $requestOptions));

            self::assertInstanceOf(\CurlShareHandle::class, $options[CURLOPT_SHARE]);
        } finally {
            $share->close();
        }
    }

    public function testNoShareByDefault(): void
    {
        self::assertArrayNotHasKey(CURLOPT_SHARE, $this->builder->build($this->request()));
    }

    public function testReusesConstantOptionsForSameSettings(): void
    {
        $options = new RequestOptions(timeout: 12.0);

        $first = $this->builder->build($this->request('GET', null, null, $options));
        $second = $this->builder->build($this->request('POST', null, null, $options));

        self::assertSame(12000, $first[CURLOPT_TIMEOUT_MS]);
        self::assertSame(12000, $second[CURLOPT_TIMEOUT_MS]);
        self::assertTrue($second[CURLOPT_SSL_VERIFYPEER]);
    }

    public function testRebuildsConstantOptionsForDifferentSettings(): void
    {
        $slow = $this->builder->build($this->request('GET', null, null, new RequestOptions(timeout: 5.0)));
        $fast = $this->builder->build($this->request('GET', null, null, new RequestOptions(timeout: 20.0)));

        self::assertSame(5000, $slow[CURLOPT_TIMEOUT_MS]);
        self::assertSame(20000, $fast[CURLOPT_TIMEOUT_MS]);
    }
}
