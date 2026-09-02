<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Auth;
use CloudCastle\Curl\Body;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\RequestOptions;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Request::class)]
final class RequestTest extends TestCase
{
    private function request(): Request
    {
        return new Request('GET', Uri::parse('https://example.com/'));
    }

    public function testDefaultsNormaliseBody(): void
    {
        $request = $this->request();

        self::assertSame('GET', $request->method());
        self::assertSame('https://example.com/', (string) $request->uri());
        self::assertNull($request->body()->postFields());
        self::assertNull($request->auth());
        self::assertNull($request->sink());
        self::assertNull($request->progress());
        self::assertSame(0, $request->resumeFrom());
        self::assertSame(30.0, $request->options()->timeout());
    }

    public function testTransferDirectives(): void
    {
        $sinkChunks = '';
        $sink = static function (string $chunk) use (&$sinkChunks): void {
            $sinkChunks .= $chunk;
        };
        $progressSeen = [];
        $progress = static function (int $a, int $b, int $c, int $d) use (&$progressSeen): void {
            $progressSeen[] = [$a, $b, $c, $d];
        };
        $request = new Request(
            'GET',
            Uri::parse('https://x/'),
            new Headers(),
            null,
            null,
            new RequestOptions(),
            $sink,
            $progress,
            100,
        );

        self::assertSame($sink, $request->sink());
        self::assertSame($progress, $request->progress());
        self::assertSame(100, $request->resumeFrom());

        $sink('chunk');
        self::assertSame('chunk', $sinkChunks);

        $progress(1, 2, 3, 4);
        self::assertSame([[1, 2, 3, 4]], $progressSeen);
    }

    public function testWithUri(): void
    {
        $request = $this->request()->withUri(Uri::parse('https://other.test/'));

        self::assertSame('https://other.test/', (string) $request->uri());
    }

    public function testWithMethod(): void
    {
        self::assertSame('POST', $this->request()->withMethod('POST')->method());
    }

    public function testWithHeaders(): void
    {
        $request = $this->request()->withHeaders(new Headers(['X-A' => 'v']));

        self::assertSame('v', $request->headers()->first('x-a'));
    }

    public function testWithBody(): void
    {
        $request = $this->request()->withBody(Body::raw('data'));

        self::assertSame('data', $request->body()->postFields());
    }

    public function testWithOptions(): void
    {
        $request = $this->request()->withOptions((new RequestOptions())->with(timeout: 1.0));

        self::assertSame(1.0, $request->options()->timeout());
    }

    public function testWithoutAuthClearsCredentials(): void
    {
        $request = new Request('GET', Uri::parse('https://x/'), new Headers(), null, Auth::bearer('t'));

        self::assertNull($request->withoutAuth()->auth());
    }

    public function testWithMethodPreservesTransferDirectives(): void
    {
        $request = new Request(
            'GET',
            Uri::parse('https://x/'),
            new Headers(),
            null,
            null,
            new RequestOptions(),
            '/tmp/x',
            null,
            50,
        );
        $changed = $request->withMethod('POST');

        self::assertSame('/tmp/x', $changed->sink());
        self::assertSame(50, $changed->resumeFrom());
    }

    public function testImmutability(): void
    {
        $request = $this->request();
        $request->withMethod('DELETE');

        self::assertSame('GET', $request->method());
    }
}
