<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit\Stream;

use CloudCastle\Curl\Body;
use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\Exception\ResponseSizeException;
use CloudCastle\Curl\Exception\TimeoutException;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\RequestOptions;
use CloudCastle\Curl\Security\Redactor;
use CloudCastle\Curl\Stream\StreamHandler;
use CloudCastle\Curl\Tests\Support\CurlSimulator;
use CloudCastle\Curl\Tests\Support\LocalServer;
use CloudCastle\Curl\Tests\Support\SimulatedTestCase;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(StreamHandler::class)]
final class StreamHandlerTest extends SimulatedTestCase
{
    private static ?LocalServer $server = null;

    #[\Override]
    public static function setUpBeforeClass(): void
    {
        self::$server = LocalServer::start();
    }

    #[\Override]
    public static function tearDownAfterClass(): void
    {
        self::$server?->stop();
        self::$server = null;
    }

    public function testResponseWithProgressAndTiming(): void
    {
        $calls = [];
        $progress = static function (int $total, int $received, int $up, int $upTotal) use (&$calls): void {
            $calls[] = [$total, $received, $up, $upTotal];
        };

        $response = (new StreamHandler())->handle(new Request('GET', $this->uri('/sized'), progress: $progress));

        self::assertSame(200, $response->status());
        self::assertSame('OK', $response->reason());
        self::assertSame('hello', $response->body());
        self::assertSame('5', $response->header('Content-Length'));
        self::assertSame($this->url('/sized'), $response->effectiveUrl());
        self::assertNull($response->sinkPath());
        self::assertSame(['transport' => 'stream', 'http_code' => 200], $response->info());
        self::assertSame([5, 5, 0, 0], end($calls));
        self::assertGreaterThan(0.0, $response->timing()->startTransfer());
        self::assertLessThanOrEqual($response->timing()->total(), $response->timing()->startTransfer());
        self::assertLessThan(10.0, $response->timing()->total());
        self::assertSame(1, CurlSimulator::openResources());
        self::assertTrue(CurlSimulator::resourcesBalanced());
    }

    public function testRequestBodyIsSent(): void
    {
        $request = new Request('POST', $this->uri('/echo'), body: Body::raw('payload', 'text/plain'));

        self::assertSame('payload', (new StreamHandler())->handle($request)->body());
    }

    public function testErrorStatusIsReturned(): void
    {
        $response = (new StreamHandler())->handle(new Request('GET', $this->uri('/status?code=404')));

        self::assertSame(404, $response->status());
        self::assertSame('status', $response->body());
    }

    public function testFileSinkOverwritesOrAppends(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'sink');
        file_put_contents($path, 'old');

        $response = (new StreamHandler())->handle(new Request('GET', $this->uri('/get'), sink: $path));
        self::assertSame('hello', file_get_contents($path));
        self::assertSame('', $response->body());
        self::assertSame($path, $response->sinkPath());

        (new StreamHandler())->handle(new Request('GET', $this->uri('/get'), sink: $path, resumeFrom: 5));
        self::assertSame('hellohello', file_get_contents($path));
        unlink($path);
    }

    public function testRejectedHeadersAbortTransfer(): void
    {
        $chunks = [];
        $request = new Request(
            'GET',
            $this->uri('/get'),
            sink: static function (string $chunk) use (&$chunks): void {
                $chunks[] = $chunk;
            },
            onHeaders: static fn (int $status, Headers $headers): bool => $headers->first('X-Method') !== 'GET',
        );

        $response = (new StreamHandler())->handle($request);

        self::assertSame(200, $response->status());
        self::assertSame([], $chunks);
    }

    public function testChunkHandlerReceivesBodyAndMayAbort(): void
    {
        $chunks = [];
        $request = new Request(
            'GET',
            $this->uri('/download'),
            sink: static function (string $chunk) use (&$chunks): bool {
                $chunks[] = $chunk;

                return false;
            },
        );

        (new StreamHandler())->handle($request);

        self::assertCount(1, $chunks);
        self::assertStringStartsWith('D', $chunks[0]);
    }

    public function testChunkHandlerNeverGetsEmptyChunks(): void
    {
        $chunks = [];
        $received = [];
        $request = new Request(
            'GET',
            $this->uri('/slow'),
            sink: static function (string $chunk) use (&$chunks): void {
                $chunks[] = $chunk;
            },
            progress: static function (int $total, int $now) use (&$received): void {
                $received[] = $now;
            },
        );

        (new StreamHandler())->handle($request);

        self::assertSame('ab', implode('', $chunks));
        self::assertSame(2, end($received));
        self::assertNotContains('', $chunks);
    }

    public function testProgressCountsBytesAcrossAllChunks(): void
    {
        $reports = [];
        $request = new Request(
            'GET',
            $this->uri('/big?mb=1'),
            sink: static fn (string $chunk): bool => $chunk !== '',
            progress: static function (int $total, int $now) use (&$reports): void {
                $reports[] = [$total, $now];
            },
        );

        (new StreamHandler())->handle($request);

        self::assertGreaterThan(1, count($reports));
        self::assertSame([0, 1_048_576], end($reports));
    }

    public function testResponseSizeLimit(): void
    {
        $options = (new RequestOptions())->with(maxResponseSize: 10);
        $sink = (string) tempnam(sys_get_temp_dir(), 'sink');

        try {
            (new StreamHandler())->handle(new Request('GET', $this->uri('/download'), options: $options, sink: $sink));
            self::fail('Ожидалось превышение лимита.');
        } catch (ResponseSizeException) {
            self::assertSame(2, CurlSimulator::openResources());
            self::assertTrue(CurlSimulator::resourcesBalanced());
        } finally {
            unlink($sink);
        }
    }

    public function testReadTimeout(): void
    {
        $options = (new RequestOptions())->with(timeout: 0.5);
        $uri = Uri::parse(str_replace('http://', 'http://user:pw@', $this->url('/slow')));

        try {
            (new StreamHandler())->handle(new Request('GET', $uri, options: $options));
            self::fail('Ожидался таймаут.');
        } catch (TimeoutException $e) {
            self::assertStringContainsString('***@127.0.0.1', $e->getMessage());
            self::assertStringNotContainsString('pw', $e->getMessage());
            self::assertSame(CURLE_OPERATION_TIMEDOUT, $e->getCode());
            self::assertTrue(CurlSimulator::resourcesBalanced());
        }
    }

    public function testConnectionErrorIsRedacted(): void
    {
        $uri = Uri::parse('http://user:pw@127.0.0.1:1/x?token=tok123');
        $sink = (string) tempnam(sys_get_temp_dir(), 'sink');
        $handler = new StreamHandler(redactor: (new Redactor())->withSecret('tok123'));

        try {
            $handler->handle(new Request('GET', $uri, sink: $sink));
            self::fail('Ожидалась сетевая ошибка.');
        } catch (NetworkException $e) {
            self::assertStringContainsString('Connection refused', $e->getMessage());
            self::assertStringContainsString('http://***@127.0.0.1:1/x?token=***', $e->getMessage());
            self::assertStringNotContainsString('pw', $e->getMessage());
            self::assertStringNotContainsString('tok123', $e->getMessage());
            self::assertSame(CURLE_COULDNT_CONNECT, $e->getCode());
            self::assertTrue(CurlSimulator::resourcesBalanced());
        } finally {
            unlink($sink);
        }
    }

    private function url(string $path): string
    {
        return (self::$server?->base() ?? '') . $path;
    }

    private function uri(string $path): Uri
    {
        return Uri::parse($this->url($path));
    }
}
