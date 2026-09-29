<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit\Stream;

use CloudCastle\Curl\Auth;
use CloudCastle\Curl\Body;
use CloudCastle\Curl\Exception\RequestException;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\HttpVersion;
use CloudCastle\Curl\Proxy;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\RequestOptions;
use CloudCastle\Curl\Stream\MultipartEncoder;
use CloudCastle\Curl\Stream\StreamContextFactory;
use CloudCastle\Curl\Tls;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(StreamContextFactory::class)]
final class StreamContextFactoryTest extends TestCase
{
    public function testMinimalRequestContext(): void
    {
        [$url, $options] = $this->factory()->create(new Request('GET', Uri::parse('https://example.com/a?b=1')));

        self::assertSame('https://example.com/a?b=1', $url);
        self::assertSame([
            'http' => [
                'method' => 'GET',
                'header' => [],
                'content' => '',
                'follow_location' => 0,
                'max_redirects' => 1,
                'ignore_errors' => true,
                'protocol_version' => 1.1,
                'timeout' => 30.0,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
                'peer_name' => 'example.com',
                'SNI_enabled' => true,
            ],
        ], $options);
    }

    public function testTimeoutHttpVersionAndTls(): void
    {
        $tls = new Tls(false, false, '/ca.pem', '/ca', '/cert.pem', '/key.pem', 'secret');
        $options = (new RequestOptions())->with(timeout: 0.0, httpVersion: HttpVersion::Http10, tls: $tls);

        [, $context] = $this->factory()->create(
            new Request('GET', Uri::parse('https://example.com/'), options: $options),
        );

        self::assertArrayNotHasKey('timeout', $context['http']);
        self::assertSame(1.0, $context['http']['protocol_version']);
        self::assertSame([
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => false,
            'peer_name' => 'example.com',
            'SNI_enabled' => true,
            'cafile' => '/ca.pem',
            'capath' => '/ca',
            'local_cert' => '/cert.pem',
            'local_pk' => '/key.pem',
            'passphrase' => 'secret',
        ], $context['ssl']);
    }

    public function testSmallTimeoutIsKept(): void
    {
        $options = (new RequestOptions())->with(timeout: 0.001);

        [, $context] = $this->factory()->create(
            new Request('GET', Uri::parse('https://example.com/'), options: $options),
        );

        self::assertSame(0.001, $context['http']['timeout']);
    }

    public function testPinnedPublicKeyIsRejected(): void
    {
        $options = (new RequestOptions())->with(tls: new Tls(pinnedPublicKey: 'sha256//abc'));

        $this->expectException(RequestException::class);
        $this->factory()->create(new Request('GET', Uri::parse('https://example.com/'), options: $options));
    }

    public function testRawBodyWithContentType(): void
    {
        $request = new Request('POST', Uri::parse('https://example.com/'), body: Body::raw('{}', 'application/json'));

        [, $context] = $this->factory()->create($request);

        self::assertSame('{}', $context['http']['content']);
        self::assertSame(['Content-Type: application/json'], $context['http']['header']);
    }

    public function testExplicitContentTypeWins(): void
    {
        $request = new Request(
            'POST',
            Uri::parse('https://example.com/'),
            new Headers(['Content-Type' => 'text/plain']),
            Body::raw('x', 'application/json'),
        );

        [, $context] = $this->factory()->create($request);

        self::assertSame(['Content-Type: text/plain'], $context['http']['header']);
    }

    public function testMultipartBodyIsEncoded(): void
    {
        $request = new Request('POST', Uri::parse('https://example.com/'), body: Body::multipart(['a' => '1']));

        [, $context] = $this->factory()->create($request);

        self::assertSame((new MultipartEncoder('B'))->encode(['a' => '1']), $context['http']['content']);
        self::assertSame(['Content-Type: multipart/form-data; boundary=B'], $context['http']['header']);
    }

    public function testDefaultEncoderUsesRandomBoundary(): void
    {
        $request = new Request('POST', Uri::parse('https://example.com/'), body: Body::multipart(['a' => '1']));

        [, $context] = (new StreamContextFactory())->create($request);

        $header = $context['http']['header'];
        self::assertIsArray($header);
        $line = $header[0] ?? null;
        self::assertIsString($line);
        self::assertMatchesRegularExpression(
            '~^Content-Type: multipart/form-data; boundary=----CloudCastle[0-9a-f]{24}$~',
            $line,
        );
    }

    public function testUploadFileIsRead(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, 'file-content');
        $request = new Request('PUT', Uri::parse('https://example.com/'), body: Body::fromFile($path));

        [, $context] = $this->factory()->create($request);
        unlink($path);

        self::assertSame('file-content', $context['http']['content']);
        self::assertSame([], $context['http']['header']);
    }

    public function testMissingUploadFileIsRejected(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'up');
        $request = new Request('PUT', Uri::parse('https://example.com/'), body: Body::fromFile($path));
        unlink($path);

        $this->expectException(RequestException::class);
        $this->factory()->create($request);
    }

    public function testBearerAndBasicAuth(): void
    {
        $uri = Uri::parse('https://example.com/');

        [, $bearer] = $this->factory()->create(new Request('GET', $uri, auth: Auth::bearer('tok')));
        [, $basic] = $this->factory()->create(new Request('GET', $uri, auth: Auth::basic('u', 'p')));
        [, $explicit] = $this->factory()->create(
            new Request('GET', $uri, new Headers(['Authorization' => 'Custom x']), auth: Auth::basic('u', 'p')),
        );

        self::assertSame(['Authorization: Bearer tok'], $bearer['http']['header']);
        self::assertSame(['Authorization: Basic ' . base64_encode('u:p')], $basic['http']['header']);
        self::assertSame(['Authorization: Custom x'], $explicit['http']['header']);
    }

    /**
     * @return iterable<string, array{Auth}>
     */
    public static function unsupportedAuth(): iterable
    {
        yield 'digest' => [Auth::digest('u', 'p')];

        yield 'ntlm' => [Auth::ntlm('u', 'p')];
    }

    #[DataProvider('unsupportedAuth')]
    public function testUnsupportedAuthIsRejected(Auth $auth): void
    {
        $this->expectException(RequestException::class);
        $this->factory()->create(new Request('GET', Uri::parse('https://example.com/'), auth: $auth));
    }

    public function testResolvedAddressIsPinned(): void
    {
        $options = (new RequestOptions())->with(resolve: [
            'other.com:443:10.0.0.1',
            'example.com:80:10.0.0.2',
            'example.com:443:93.184.216.34,93.184.216.35',
        ]);
        $request = new Request('GET', Uri::parse('https://example.com/p?q=1#frag'), options: $options);

        [$url, $context] = $this->factory()->create($request);

        self::assertSame('https://93.184.216.34:443/p?q=1', $url);
        self::assertSame(['Host: example.com'], $context['http']['header']);
        self::assertSame('example.com', $context['ssl']['peer_name']);
    }

    public function testPinnedIpv6AndCustomPort(): void
    {
        $options = (new RequestOptions())->with(resolve: ['example.com:8080:2001:db8::1']);
        $request = new Request('GET', Uri::parse('http://example.com:8080'), options: $options);

        [$url, $context] = $this->factory()->create($request);

        self::assertSame('http://[2001:db8::1]:8080/', $url);
        self::assertSame(['Host: example.com:8080'], $context['http']['header']);
    }

    public function testPinnedKeepsExplicitHost(): void
    {
        $options = (new RequestOptions())->with(resolve: ['example.com:443:10.0.0.1']);
        $request = new Request(
            'GET',
            Uri::parse('https://example.com/'),
            new Headers(['Host' => 'virtual.test']),
            options: $options,
        );

        [, $context] = $this->factory()->create($request);

        self::assertSame(['Host: virtual.test'], $context['http']['header']);
    }

    public function testHttpProxyWithCredentials(): void
    {
        $options = (new RequestOptions())->with(proxy: new Proxy('http://proxy.local:3128', CURLPROXY_HTTP, 'u', 'p'));

        [, $context] = $this->factory()->create(
            new Request('GET', Uri::parse('http://example.com/'), options: $options),
        );

        self::assertSame('tcp://proxy.local:3128', $context['http']['proxy']);
        self::assertTrue($context['http']['request_fulluri']);
        self::assertSame(['Proxy-Authorization: Basic ' . base64_encode('u:p')], $context['http']['header']);
    }

    public function testProxyWithoutSchemeAndCredentials(): void
    {
        $options = (new RequestOptions())->with(proxy: new Proxy('proxy.local:3128'));

        [, $context] = $this->factory()->create(
            new Request('GET', Uri::parse('http://example.com/'), options: $options),
        );

        self::assertSame('tcp://proxy.local:3128', $context['http']['proxy']);
        self::assertSame([], $context['http']['header']);
    }

    public function testSocksProxyIsRejected(): void
    {
        $options = (new RequestOptions())->with(proxy: Proxy::socks5('socks5://proxy.local:1080'));

        $this->expectException(RequestException::class);
        $this->factory()->create(new Request('GET', Uri::parse('http://example.com/'), options: $options));
    }

    /**
     * @return iterable<string, array{string, string, bool}>
     */
    public static function noProxyCases(): iterable
    {
        yield 'wildcard' => ['*', 'example.com', true];

        yield 'exact' => ['other.com, example.com', 'example.com', true];

        yield 'suffix' => ['.example.com', 'api.example.com', true];

        yield 'suffix without dot' => ['example.com', 'api.example.com', true];

        yield 'partial label' => ['ample.com', 'example.com', false];

        yield 'empty entries' => [' , ,', 'example.com', false];

        yield 'dots only' => ['..', 'example.com', false];
    }

    #[DataProvider('noProxyCases')]
    public function testNoProxy(string $noProxy, string $host, bool $bypassed): void
    {
        $proxy = new Proxy('http://proxy.local:3128', noProxy: $noProxy);
        $options = (new RequestOptions())->with(proxy: $proxy);

        [, $context] = $this->factory()->create(
            new Request('GET', Uri::parse('http://' . $host . '/'), options: $options),
        );

        self::assertSame(!$bypassed, isset($context['http']['proxy']));
    }

    private function factory(): StreamContextFactory
    {
        return new StreamContextFactory(static fn (): MultipartEncoder => new MultipartEncoder('B'));
    }
}
