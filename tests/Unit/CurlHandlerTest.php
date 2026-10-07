<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Body;
use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\Exception\ResponseSizeException;
use CloudCastle\Curl\Exception\TimeoutException;
use CloudCastle\Curl\Handler\CurlHandler;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\RequestOptions;
use CloudCastle\Curl\Security\Redactor;
use CloudCastle\Curl\Tests\Support\CurlSimulator;
use CloudCastle\Curl\Tests\Support\SimulatedTestCase;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(CurlHandler::class)]
final class CurlHandlerTest extends SimulatedTestCase
{
    private CurlHandler $handler;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->handler = new CurlHandler();
    }

    /**
     * @param non-empty-string $method
     * @param string|(callable(string): void)|null $sink
     */
    private function request(
        string $method = 'GET',
        ?Body $body = null,
        ?RequestOptions $options = null,
        string|callable|null $sink = null,
    ): Request {
        return new Request(
            $method,
            Uri::parse('https://example.com/'),
            new Headers(),
            $body,
            null,
            $options ?? new RequestOptions(),
            $sink,
        );
    }

    public function testSuccessfulResponse(): void
    {
        CurlSimulator::queueResponse(200, ['Content-Type' => 'text/plain'], 'hello', [
            'total_time' => 0.42,
            'url' => 'https://example.com/final',
        ]);

        $response = $this->handler->handle($this->request());

        self::assertSame(200, $response->status());
        self::assertSame('OK', $response->reason());
        self::assertSame('hello', $response->body());
        self::assertSame('text/plain', $response->header('content-type'));
        self::assertSame(0.42, $response->timing()->total());
        self::assertSame('https://example.com/final', $response->effectiveUrl());
        self::assertNull($response->sinkPath());
    }

    public function testStatusFallsBackToInfoHttpCode(): void
    {
        CurlSimulator::queueRaw([], '', ['http_code' => 222]);

        self::assertSame(222, $this->handler->handle($this->request())->status());
    }

    public function testReusesHandleAcrossRequests(): void
    {
        CurlSimulator::queueResponse(200, [], 'first');
        CurlSimulator::queueResponse(200, [], 'second');

        $first = $this->handler->handle($this->request());
        $second = $this->handler->handle($this->request());

        self::assertSame('first', $first->body());
        self::assertSame('second', $second->body());
        // дескриптор создаётся один раз и переиспользуется (keep-alive)
        self::assertSame(1, CurlSimulator::initCalls());
        // при втором обмене дескриптор сбрасывается через curl_reset, а не создаётся заново
        self::assertSame(1, CurlSimulator::resetCalls());
    }

    public function testInitFailureThrows(): void
    {
        CurlSimulator::failInit();

        $this->expectException(NetworkException::class);
        $this->handler->handle($this->request());
    }

    public function testNetworkErrorThrows(): void
    {
        CurlSimulator::queueError(7, 'connection refused');

        try {
            $this->handler->handle($this->request());
            self::fail('Ожидалось исключение.');
        } catch (NetworkException $e) {
            self::assertNotInstanceOf(TimeoutException::class, $e);
            self::assertSame(7, $e->curlErrno());
            self::assertStringContainsString('connection refused', $e->getMessage());
        }
    }

    public function testTimeoutErrorThrowsTimeout(): void
    {
        CurlSimulator::queueError(CURLE_OPERATION_TIMEDOUT, 'timed out');

        $this->expectException(TimeoutException::class);
        $this->handler->handle($this->request());
    }

    public function testRedactsCredentialsInErrorUrl(): void
    {
        CurlSimulator::queueError(7, 'boom');
        $request = new Request('GET', Uri::parse('https://user:secret@example.com/'));

        try {
            $this->handler->handle($request);
            self::fail('Ожидалось исключение.');
        } catch (NetworkException $e) {
            self::assertStringNotContainsString('secret', $e->getMessage());
            self::assertStringContainsString('***', $e->getMessage());
        }
    }

    public function testResponseTooLargeThrows(): void
    {
        CurlSimulator::queueResponse(200, [], str_repeat('x', 100));
        $options = (new RequestOptions())->with(maxResponseSize: 10);

        $this->expectException(ResponseSizeException::class);
        $this->handler->handle($this->request('GET', null, $options));
    }

    public function testStreamsToFileSinkTruncatingExisting(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'dl');
        file_put_contents($path, 'STALE-PREVIOUS-CONTENT');
        CurlSimulator::queueResponse(200, [], 'downloaded');

        try {
            $response = $this->handler->handle($this->request('GET', null, null, $path));

            self::assertSame($path, $response->sinkPath());
            self::assertSame('', $response->body());
            self::assertSame('downloaded', (string) file_get_contents($path));
            self::assertTrue(CurlSimulator::resourcesBalanced());
        } finally {
            @unlink($path);
        }
    }

    public function testResumeAppendsToExistingFile(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'dl');
        file_put_contents($path, 'HEAD-');
        CurlSimulator::queueResponse(206, [], 'tail');
        $request = new Request(
            'GET',
            Uri::parse('https://example.com/'),
            new Headers(),
            null,
            null,
            new RequestOptions(),
            $path,
            null,
            5,
        );

        try {
            $this->handler->handle($request);

            self::assertSame('HEAD-tail', (string) file_get_contents($path));
        } finally {
            @unlink($path);
        }
    }

    public function testCallableSinkLeavesSinkPathNull(): void
    {
        $captured = '';
        $sink = static function (string $chunk) use (&$captured): void {
            $captured .= $chunk;
        };
        CurlSimulator::queueResponse(200, [], 'streamed');

        $response = $this->handler->handle($this->request('GET', null, null, $sink));

        self::assertNull($response->sinkPath());
        self::assertSame('', $response->body());
        self::assertSame('streamed', $captured);
    }

    public function testStatusFromStringHttpCode(): void
    {
        CurlSimulator::queueRaw([], '', ['http_code' => '234']);

        self::assertSame(234, $this->handler->handle($this->request())->status());
    }

    public function testStatusZeroWhenNoHeadersOrHttpCode(): void
    {
        CurlSimulator::queueRaw([], '', []);

        self::assertSame(0, $this->handler->handle($this->request())->status());
    }

    public function testClosesAllResourcesOnSuccess(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, 'upload');
        $sinkPath = (string) tempnam(sys_get_temp_dir(), 'dl');
        CurlSimulator::queueResponse(200, [], 'ok');

        try {
            $this->handler->handle($this->request('PUT', Body::fromFile($path), null, $sinkPath));

            self::assertSame(2, CurlSimulator::openResources());
            self::assertTrue(CurlSimulator::resourcesBalanced());
        } finally {
            @unlink($path);
            @unlink($sinkPath);
        }
    }

    public function testClosesResourcesWhenProgressThrows(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, 'upload');
        $sinkPath = (string) tempnam(sys_get_temp_dir(), 'dl');
        CurlSimulator::queueResponse(200, [], 'ok');
        $progress = static function (): never {
            throw new \RuntimeException('progress boom');
        };
        $request = new Request(
            'PUT',
            Uri::parse('https://example.com/'),
            new Headers(),
            Body::fromFile($path),
            null,
            new RequestOptions(),
            $sinkPath,
            $progress,
        );

        try {
            $this->handler->handle($request);
            self::fail('Ожидалось исключение из колбэка прогресса.');
        } catch (\RuntimeException $e) {
            self::assertSame('progress boom', $e->getMessage());
            self::assertTrue(CurlSimulator::resourcesBalanced());
        } finally {
            @unlink($path);
            @unlink($sinkPath);
        }
    }

    public function testUploadFileSendsWithUploadOption(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, 'upload-body');
        CurlSimulator::queueResponse(200, [], 'ok');

        try {
            $response = $this->handler->handle($this->request('PUT', Body::fromFile($path)));

            self::assertSame(200, $response->status());
            self::assertTrue(CurlSimulator::lastOptions()[CURLOPT_UPLOAD]);
        } finally {
            @unlink($path);
        }
    }

    public function testUploadOpenFailureThrows(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, 'x');
        $body = Body::fromFile($path);
        unlink($path);

        $this->expectException(NetworkException::class);
        $this->handler->handle($this->request('PUT', $body));
    }

    public function testCustomRedactorMasksSecretsInErrors(): void
    {
        CurlSimulator::queueError(7, 'refused by token-42');
        $handler = new CurlHandler(redactor: (new Redactor())->withSecret('token-42'));

        try {
            $handler->handle($this->request());
            self::fail('Ожидалось исключение.');
        } catch (NetworkException $e) {
            self::assertStringNotContainsString('token-42', $e->getMessage());
        }
    }

    public function testVerboseLogFlushedAfterExchangeEvenOnError(): void
    {
        $received = [];
        $log = new \CloudCastle\Curl\VerboseLog(static function (string $text) use (&$received): void {
            $received[] = $text;
        });
        $options = new RequestOptions(tuning: new \CloudCastle\Curl\Tuning(verbose: $log));

        fwrite($log->stream(), "> Authorization: Bearer t\n");
        CurlSimulator::queueError(7, 'refused');

        try {
            $this->handler->handle($this->request(options: $options));
            self::fail('Ожидался сетевой сбой');
        } catch (NetworkException) {
        }

        self::assertSame(["> Authorization: ***\n"], $received);
    }
}
