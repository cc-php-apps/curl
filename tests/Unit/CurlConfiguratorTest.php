<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Body;
use CloudCastle\Curl\Handler\CurlConfigurator;
use CloudCastle\Curl\Handler\ResponseAccumulator;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\RequestOptions;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CurlConfigurator::class)]
final class CurlConfiguratorTest extends TestCase
{
    public function testWiresHeaderAndBodyCallbacks(): void
    {
        $configurator = new CurlConfigurator();
        $accumulator = new ResponseAccumulator(1024);
        $request = new Request('GET', Uri::parse('https://x/'));

        $options = $configurator->configure($request, $accumulator, null);
        $handle = curl_init();
        self::assertInstanceOf(\CurlHandle::class, $handle);

        $header = $options[CURLOPT_HEADERFUNCTION];
        $write = $options[CURLOPT_WRITEFUNCTION];
        self::assertIsCallable($header);
        self::assertIsCallable($write);

        $header($handle, "X-A: 1\r\n");
        $write($handle, 'body');
        unset($handle);

        self::assertSame(["X-A: 1\r\n"], $accumulator->headerLines());
        self::assertSame('body', $accumulator->body());
        self::assertSame('https://x/', $options[CURLOPT_URL]);
    }

    public function testReceiversContainOnlyDataCallbacks(): void
    {
        $receivers = (new CurlConfigurator())->receivers(new ResponseAccumulator(1024));

        self::assertSame([CURLOPT_HEADERFUNCTION, CURLOPT_WRITEFUNCTION], array_keys($receivers));
    }

    public function testNoProgressOptionsWithoutCallback(): void
    {
        $options = (new CurlConfigurator())->configure(
            new Request('GET', Uri::parse('https://x/')),
            new ResponseAccumulator(1024),
            null,
        );

        self::assertArrayNotHasKey(CURLOPT_PROGRESSFUNCTION, $options);
        self::assertArrayNotHasKey(CURLOPT_NOPROGRESS, $options);
    }

    public function testProgressCallbackWired(): void
    {
        $captured = [];
        $progress = static function (int $dt, int $dn, int $ut, int $un) use (&$captured): void {
            $captured = [$dt, $dn, $ut, $un];
        };
        $request = new Request(
            'GET',
            Uri::parse('https://x/'),
            new Headers(),
            null,
            null,
            new RequestOptions(),
            null,
            $progress,
        );

        $options = (new CurlConfigurator())->configure($request, new ResponseAccumulator(1024), null);
        self::assertFalse($options[CURLOPT_NOPROGRESS]);

        $handle = curl_init();
        self::assertInstanceOf(\CurlHandle::class, $handle);
        $callback = $options[CURLOPT_PROGRESSFUNCTION];
        self::assertIsCallable($callback);
        $result = $callback($handle, 10, 5, 2, 1);
        unset($handle);

        self::assertSame(0, $result);
        self::assertSame([10, 5, 2, 1], $captured);
    }

    public function testUploadOptionsWhenStreamGiven(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, 'data-content');

        try {
            $request = new Request('PUT', Uri::parse('https://x/'), new Headers(), Body::fromFile($path));
            $stream = fopen($path, 'rb');
            self::assertIsResource($stream);

            $options = (new CurlConfigurator())->configure($request, new ResponseAccumulator(1024), $stream);

            self::assertTrue($options[CURLOPT_UPLOAD]);
            self::assertSame($stream, $options[CURLOPT_INFILE]);
            self::assertSame(strlen('data-content'), $options[CURLOPT_INFILESIZE]);
            fclose($stream);
        } finally {
            @unlink($path);
        }
    }

    public function testNoUploadOptionsWithoutStream(): void
    {
        $options = (new CurlConfigurator())->configure(
            new Request('GET', Uri::parse('https://x/')),
            new ResponseAccumulator(1024),
            null,
        );

        self::assertArrayNotHasKey(CURLOPT_UPLOAD, $options);
        self::assertArrayNotHasKey(CURLOPT_INFILE, $options);
    }

    public function testFileSinkIsWrittenByCurlUnderSizeGuard(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'sink');

        try {
            $accumulator = new ResponseAccumulator(10, $path);
            $request = new Request('GET', Uri::parse('https://x/'));
            $options = (new CurlConfigurator())->configure($request, $accumulator, null);

            self::assertSame($accumulator->fileStream(), $options[CURLOPT_FILE]);
            self::assertArrayNotHasKey(CURLOPT_WRITEFUNCTION, $options);
            self::assertFalse($options[CURLOPT_NOPROGRESS]);

            $handle = curl_init();
            self::assertInstanceOf(\CurlHandle::class, $handle);
            $guard = $options[CURLOPT_PROGRESSFUNCTION];
            self::assertIsCallable($guard);
            self::assertSame(0, $guard($handle, 0, 10, 0, 0));
            self::assertFalse($accumulator->overflowed());
            self::assertSame(1, $guard($handle, 0, 11, 0, 0));
            self::assertTrue($accumulator->overflowed());
            $accumulator->close();
        } finally {
            @unlink($path);
        }
    }

    public function testProgressIsNotReportedPastSizeLimit(): void
    {
        $calls = 0;
        $progress = static function () use (&$calls): void {
            ++$calls;
        };
        $request = new Request(
            'GET',
            Uri::parse('https://x/'),
            new Headers(),
            null,
            null,
            new RequestOptions(),
            null,
            $progress,
        );

        $options = (new CurlConfigurator())->configure($request, new ResponseAccumulator(4), null);
        $handle = curl_init();
        self::assertInstanceOf(\CurlHandle::class, $handle);
        $callback = $options[CURLOPT_PROGRESSFUNCTION];
        self::assertIsCallable($callback);

        self::assertSame(1, $callback($handle, 0, 5, 0, 0));
        self::assertSame(0, $calls);
    }
}
