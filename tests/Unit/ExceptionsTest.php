<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\CurlException;
use CloudCastle\Curl\Exception\JsonException;
use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\Exception\RequestException;
use CloudCastle\Curl\Exception\ResponseSizeException;
use CloudCastle\Curl\Exception\SsrfException;
use CloudCastle\Curl\Exception\TimeoutException;
use CloudCastle\Curl\Exception\TooManyRedirectsException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CurlException::class)]
#[CoversClass(RequestException::class)]
#[CoversClass(NetworkException::class)]
#[CoversClass(TimeoutException::class)]
#[CoversClass(SsrfException::class)]
#[CoversClass(TooManyRedirectsException::class)]
#[CoversClass(ResponseSizeException::class)]
#[CoversClass(JsonException::class)]
final class ExceptionsTest extends TestCase
{
    public function testRequestExceptionFactories(): void
    {
        self::assertStringContainsString('!!', RequestException::invalidMethod('!!')->getMessage());
        self::assertStringContainsString('bad', RequestException::malformedUrl('bad')->getMessage());
        self::assertStringContainsString('nohost', RequestException::missingHost('nohost')->getMessage());
        self::assertStringContainsString('ftp', RequestException::disallowedScheme('ftp', ['http'])->getMessage());
        self::assertStringContainsString('http', RequestException::disallowedScheme('ftp', ['http'])->getMessage());
        self::assertStringContainsString('(нет)', RequestException::disallowedScheme('ftp', [])->getMessage());
        self::assertStringContainsString('reason', RequestException::conflictingBody('reason')->getMessage());
        self::assertStringContainsString('/path', RequestException::unreadableUploadFile('/path')->getMessage());
    }

    public function testNetworkExceptionKeepsErrno(): void
    {
        $exception = NetworkException::fromCurl('GET', 'https://x/', 'boom', 7);

        self::assertSame(7, $exception->curlErrno());
        self::assertStringContainsString('GET', $exception->getMessage());
        self::assertStringContainsString('boom', $exception->getMessage());
    }

    public function testNetworkExceptionInitFailed(): void
    {
        self::assertNotSame('', NetworkException::initFailed()->getMessage());
    }

    public function testNetworkExceptionDefaultErrno(): void
    {
        self::assertSame(0, (new NetworkException('x'))->curlErrno());
    }

    public function testTimeoutExceptionIsNetwork(): void
    {
        $exception = TimeoutException::forRequest('POST', 'https://x/', 5.0, 28);

        self::assertSame(28, $exception->curlErrno());
        self::assertStringContainsString('5', $exception->getMessage());
    }

    public function testSsrfExceptionFactories(): void
    {
        self::assertStringContainsString('10.0.0.1', SsrfException::blocked('host', '10.0.0.1')->getMessage());
        self::assertStringContainsString('host', SsrfException::unresolvable('host')->getMessage());
    }

    public function testTooManyRedirects(): void
    {
        $exception = TooManyRedirectsException::limitReached(5, 'https://x/');

        self::assertStringContainsString('5', $exception->getMessage());
    }

    public function testResponseSizeException(): void
    {
        self::assertStringContainsString('1024', ResponseSizeException::exceeded(1024)->getMessage());
    }

    public function testJsonExceptionFactories(): void
    {
        self::assertStringContainsString('enc', JsonException::encodeFailed('enc')->getMessage());
        self::assertStringContainsString('dec', JsonException::decodeFailed('dec')->getMessage());
    }

    public function testReasonWithoutMethodAndUrl(): void
    {
        self::assertSame('boom', NetworkException::fromCurl('GET', 'https://x/?p=1', 'boom', 7)->reason());
        self::assertSame(
            'неизвестная ошибка cURL',
            NetworkException::fromCurl('GET', 'https://x/', '', 7)->reason(),
        );
        self::assertSame(
            'таймаут: превышен лимит 5.000 c',
            TimeoutException::forRequest('POST', 'https://x/?p=1', 5.0, 28)->reason(),
        );
        self::assertSame('целиком', (new NetworkException('целиком'))->reason());
    }
}
