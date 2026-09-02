<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\JsonException;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Timing;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Response::class)]
final class ResponseTest extends TestCase
{
    private function response(int $status, string $body = '', ?Headers $headers = null): Response
    {
        return new Response($status, 'OK', $headers ?? new Headers(), $body, new Timing(), 'https://example.com/');
    }

    public function testAccessors(): void
    {
        $headers = new Headers(['X-A' => 'v']);
        $response = new Response(200, 'OK', $headers, 'body', new Timing(), 'https://x/', '/tmp/f');

        self::assertSame(200, $response->status());
        self::assertSame('OK', $response->reason());
        self::assertSame($headers, $response->headers());
        self::assertSame('v', $response->header('x-a'));
        self::assertSame('body', $response->body());
        self::assertSame('https://x/', $response->effectiveUrl());
        self::assertSame('/tmp/f', $response->sinkPath());
        self::assertSame(0.0, $response->timing()->total());
    }

    public function testSinkPathNullByDefault(): void
    {
        self::assertNull($this->response(200)->sinkPath());
    }

    public function testStatusClasses(): void
    {
        self::assertTrue($this->response(204)->isSuccessful());
        self::assertFalse($this->response(300)->isSuccessful());
        self::assertTrue($this->response(301)->isRedirect());
        self::assertFalse($this->response(200)->isRedirect());
        self::assertTrue($this->response(404)->isClientError());
        self::assertFalse($this->response(500)->isClientError());
        self::assertTrue($this->response(503)->isServerError());
        self::assertFalse($this->response(499)->isServerError());
    }

    public function testStatusBoundaries(): void
    {
        self::assertFalse($this->response(199)->isSuccessful());
        self::assertTrue($this->response(200)->isSuccessful());
        self::assertTrue($this->response(299)->isSuccessful());
        self::assertTrue($this->response(300)->isRedirect());
        self::assertFalse($this->response(400)->isRedirect());
        self::assertTrue($this->response(399)->isRedirect());
        self::assertTrue($this->response(400)->isClientError());
        self::assertTrue($this->response(500)->isServerError());
        self::assertFalse($this->response(400)->isServerError());
    }

    public function testJsonDecodesAssociative(): void
    {
        self::assertSame(['a' => 1], $this->response(200, '{"a":1}')->json());
    }

    public function testJsonDecodesObject(): void
    {
        $decoded = $this->response(200, '{"a":1}')->json(false);

        self::assertIsObject($decoded);
    }

    public function testJsonThrowsOnInvalid(): void
    {
        $this->expectException(JsonException::class);
        $this->response(200, 'not json')->json();
    }

    public function testSaveToWritesBody(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'resp');

        try {
            $written = $this->response(200, 'payload')->saveTo($path);

            self::assertSame(7, $written);
            self::assertSame('payload', (string) file_get_contents($path));
        } finally {
            @unlink($path);
        }
    }

    public function testSaveToThrowsOnFailure(): void
    {
        $this->expectException(\CloudCastle\Curl\Exception\CurlException::class);
        $this->response(200, 'x')->saveTo('/no/such/dir/file');
    }
}
