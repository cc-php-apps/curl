<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Auth;
use CloudCastle\Curl\Body;
use CloudCastle\Curl\CurlCommandExporter;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\HttpVersion;
use CloudCastle\Curl\Proxy;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\RequestOptions;
use CloudCastle\Curl\Security\Redactor;
use CloudCastle\Curl\Tls;
use CloudCastle\Curl\UploadFile;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CurlCommandExporter::class)]
final class CurlCommandExporterTest extends TestCase
{
    private CurlCommandExporter $exporter;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->exporter = new CurlCommandExporter();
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
        string $url = 'https://example.com/p',
    ): Request {
        return new Request(
            $method,
            Uri::parse($url),
            new Headers($headers),
            $body,
            $auth,
            $options ?? new RequestOptions(),
        );
    }

    public function testGetOmitsMethodFlag(): void
    {
        $command = $this->exporter->export($this->request());

        self::assertStringStartsWith('curl', $command);
        self::assertStringNotContainsString('-X', $command);
        self::assertStringContainsString("'https://example.com/p'", $command);
    }

    public function testPostIncludesMethodFlag(): void
    {
        self::assertStringContainsString('-X POST', $this->exporter->export($this->request('POST')));
    }

    public function testHeadersRendered(): void
    {
        $command = $this->exporter->export($this->request('GET', null, null, null, ['X-A' => '1', 'X-B' => '2']));

        self::assertStringContainsString("-H 'X-A: 1'", $command);
        self::assertStringContainsString("-H 'X-B: 2'", $command);
    }

    public function testSensitiveHeaderMaskedByDefault(): void
    {
        $request = $this->request('GET', null, null, null, ['Authorization' => 'Bearer secret']);
        $command = $this->exporter->export($request);

        self::assertStringContainsString("-H 'Authorization: ***'", $command);
        self::assertStringNotContainsString('secret', $command);
    }

    public function testContentTypeFromBody(): void
    {
        $command = $this->exporter->export($this->request('POST', Body::json(['a' => 1])));

        self::assertStringContainsString("-H 'Content-Type: application/json'", $command);
    }

    public function testBearerAuthMaskedAndRaw(): void
    {
        $request = $this->request('GET', null, Auth::bearer('tok'));

        self::assertStringContainsString("-H 'Authorization: Bearer ***'", $this->exporter->export($request));
        self::assertStringContainsString("-H 'Authorization: Bearer tok'", $this->exporter->export($request, false));
    }

    public function testBasicAuthUsesUserFlag(): void
    {
        $request = $this->request('GET', null, Auth::basic('user', 'pass'));

        self::assertStringContainsString("-u 'user:***'", $this->exporter->export($request));
        self::assertStringContainsString("-u 'user:pass'", $this->exporter->export($request, false));
    }

    public function testRawBodyRendered(): void
    {
        $command = $this->exporter->export($this->request('POST', Body::raw('payload')));

        self::assertStringContainsString("--data 'payload'", $command);
    }

    public function testMultipartRendered(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, 'x');

        try {
            $command = $this->exporter->export($this->request('POST', Body::multipart(['a' => '1'], ['f' => $path])));

            self::assertStringContainsString("-F 'a=1'", $command);
            self::assertStringContainsString("-F 'f=@" . $path . "'", $command);
        } finally {
            @unlink($path);
        }
    }

    public function testMultipartRendersInMemoryFileByName(): void
    {
        $body = Body::multipart([], ['blob' => UploadFile::fromString('bytes', 'blob.bin')]);

        $command = $this->exporter->export($this->request('POST', $body));

        self::assertStringContainsString("-F 'blob=@blob.bin'", $command);
    }

    public function testUploadRendered(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, 'x');

        try {
            $command = $this->exporter->export($this->request('PUT', Body::fromFile($path)));

            self::assertStringContainsString("--upload-file '" . $path . "'", $command);
        } finally {
            @unlink($path);
        }
    }

    public function testInsecureFlag(): void
    {
        $options = (new RequestOptions())->with(tls: Tls::insecure());
        $command = $this->exporter->export($this->request('GET', null, null, $options));

        self::assertStringContainsString(' -k', $command);
    }

    public function testRedirectAndCompressionFlags(): void
    {
        $options = (new RequestOptions())->with(maxRedirects: 7);
        $command = $this->exporter->export($this->request('GET', null, null, $options));

        self::assertStringContainsString('-L', $command);
        self::assertStringContainsString('--max-redirs 7', $command);
        self::assertStringContainsString('--compressed', $command);
    }

    public function testNoFollowNoCompression(): void
    {
        $options = (new RequestOptions())->with(followRedirects: false, decompress: false);
        $command = $this->exporter->export($this->request('GET', null, null, $options));

        self::assertStringNotContainsString('-L', $command);
        self::assertStringNotContainsString('--compressed', $command);
    }

    public function testProxyFlag(): void
    {
        $options = (new RequestOptions())->with(proxy: new Proxy('proxy:8080'));
        $command = $this->exporter->export($this->request('GET', null, null, $options));

        self::assertStringContainsString("-x 'proxy:8080'", $command);
    }

    public function testHttpVersionFlags(): void
    {
        self::assertStringContainsString('--http1.0', $this->exportWithVersion(HttpVersion::Http10));
        self::assertStringContainsString('--http1.1', $this->exportWithVersion(HttpVersion::Http11));
        self::assertStringContainsString('--http2', $this->exportWithVersion(HttpVersion::Http2));
        self::assertStringContainsString('--http2', $this->exportWithVersion(HttpVersion::Http2PriorKnowledge));
        self::assertStringContainsString('--http3', $this->exportWithVersion(HttpVersion::Http3));
        self::assertStringNotContainsString('--http', $this->exportWithVersion(HttpVersion::Default));
    }

    public function testTimeoutFlags(): void
    {
        $options = (new RequestOptions())->with(timeout: 12.5, connectTimeout: 3.0);
        $command = $this->exporter->export($this->request('GET', null, null, $options));

        self::assertStringContainsString('--connect-timeout 3 --max-time 12.5', $command);
    }

    public function testBodySecretsRedactedWhenRedactorHasSecret(): void
    {
        $exporter = new CurlCommandExporter((new Redactor())->withSecret('leaked-token'));
        $request = $this->request('POST', Body::raw('payload leaked-token here'));

        self::assertStringNotContainsString('leaked-token', $exporter->export($request));
        self::assertStringContainsString('leaked-token', $exporter->export($request, false));
    }

    public function testUrlCredentialsRedaction(): void
    {
        $request = $this->request('GET', null, null, null, [], 'https://user:pass@example.com/p');

        self::assertStringContainsString('***@example.com', $this->exporter->export($request));
        self::assertStringContainsString('user:pass@example.com', $this->exporter->export($request, false));
    }

    public function testEscapesSingleQuotes(): void
    {
        $command = $this->exporter->export($this->request('GET', null, null, null, ['X-Q' => "a'b"]));

        self::assertStringContainsString("'X-Q: a'\\''b'", $command);
    }

    private function exportWithVersion(HttpVersion $version): string
    {
        $options = (new RequestOptions())->with(httpVersion: $version);

        return $this->exporter->export($this->request('GET', null, null, $options));
    }
}
