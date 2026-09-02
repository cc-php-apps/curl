<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\CurlException;
use CloudCastle\Curl\ShareHandle;
use CloudCastle\Curl\Tests\Support\CurlSimulator;
use CloudCastle\Curl\Tests\Support\SimulatedTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(ShareHandle::class)]
final class ShareHandleTest extends SimulatedTestCase
{
    public function testProvidesHandle(): void
    {
        $share = new ShareHandle();

        self::assertFalse($share->isClosed());
        self::assertSame($share->handle(), $share->handle());
        $share->close();
    }

    public function testDefaultsShareDnsAndSslOnly(): void
    {
        $share = new ShareHandle();

        self::assertSame([CURL_LOCK_DATA_DNS, CURL_LOCK_DATA_SSL_SESSION], CurlSimulator::shareData());
        $share->close();
    }

    public function testAllOptionsShareEveryDataType(): void
    {
        $share = new ShareHandle(shareDns: true, shareSsl: true, shareCookies: true, shareConnections: true);

        self::assertSame(
            [CURL_LOCK_DATA_DNS, CURL_LOCK_DATA_SSL_SESSION, CURL_LOCK_DATA_COOKIE, CURL_LOCK_DATA_CONNECT],
            CurlSimulator::shareData(),
        );
        $share->close();
    }

    public function testDisablingDnsExcludesIt(): void
    {
        $share = new ShareHandle(shareDns: false, shareSsl: true, shareCookies: false, shareConnections: false);

        self::assertSame([CURL_LOCK_DATA_SSL_SESSION], CurlSimulator::shareData());
        $share->close();
    }

    public function testDisablingSslExcludesIt(): void
    {
        $share = new ShareHandle(shareDns: true, shareSsl: false, shareCookies: false, shareConnections: false);

        self::assertSame([CURL_LOCK_DATA_DNS], CurlSimulator::shareData());
        $share->close();
    }

    public function testEnablingCookiesIncludesIt(): void
    {
        $share = new ShareHandle(shareDns: true, shareSsl: true, shareCookies: true, shareConnections: false);

        self::assertSame(
            [CURL_LOCK_DATA_DNS, CURL_LOCK_DATA_SSL_SESSION, CURL_LOCK_DATA_COOKIE],
            CurlSimulator::shareData(),
        );
        $share->close();
    }

    public function testAllDisabledSharesNothing(): void
    {
        $share = new ShareHandle(shareDns: false, shareSsl: false, shareCookies: false, shareConnections: false);

        self::assertSame([], CurlSimulator::shareData());
        $share->close();
    }

    public function testCloseMarksClosedAndReleasesHandle(): void
    {
        $share = new ShareHandle();
        $share->close();

        self::assertTrue($share->isClosed());
    }

    public function testCloseIsIdempotent(): void
    {
        $share = new ShareHandle();
        $share->close();
        $share->close();

        self::assertTrue($share->isClosed());
    }

    public function testHandleAfterCloseThrows(): void
    {
        $share = new ShareHandle();
        $share->close();

        $this->expectException(CurlException::class);
        $share->handle();
    }

    public function testSetoptFailureThrows(): void
    {
        CurlSimulator::failShareSetopt();

        $this->expectException(CurlException::class);
        new ShareHandle();
    }
}
