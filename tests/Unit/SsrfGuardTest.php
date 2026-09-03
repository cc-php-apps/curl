<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\RequestException;
use CloudCastle\Curl\Exception\SsrfException;
use CloudCastle\Curl\Security\SsrfGuard;
use CloudCastle\Curl\Tests\Support\CurlSimulator;
use CloudCastle\Curl\Tests\Support\SimulatedTestCase;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(SsrfGuard::class)]
final class SsrfGuardTest extends SimulatedTestCase
{
    public function testAllowedSchemesDefault(): void
    {
        self::assertSame(['http', 'https'], (new SsrfGuard())->allowedSchemes());
    }

    public function testAllowsPublicAddressAndReturnsCheckedIps(): void
    {
        CurlSimulator::setDns(['93.184.216.34', '93.184.216.35']);

        $addresses = (new SsrfGuard())->assertAllowed(Uri::parse('https://example.com/'), false);

        self::assertSame(['93.184.216.34', '93.184.216.35'], $addresses);
    }

    public function testAllowsIpLiteralWithoutDnsReturnsNull(): void
    {
        self::assertNull((new SsrfGuard())->assertAllowed(Uri::parse('https://93.184.216.34/'), false));
    }

    public function testBlocksPrivateIpLiteral(): void
    {
        $this->expectException(SsrfException::class);
        (new SsrfGuard())->assertAllowed(Uri::parse('https://127.0.0.1/'), false);
    }

    public function testReturnsNullWhenPrivateNetworkAllowed(): void
    {
        CurlSimulator::setDns(['93.184.216.34']);

        self::assertNull((new SsrfGuard())->assertAllowed(Uri::parse('https://example.com/'), true));
    }

    public function testBlocksMissingHost(): void
    {
        $this->expectException(RequestException::class);
        $this->expectExceptionMessage('отсутствует хост');
        (new SsrfGuard())->assertAllowed(Uri::parse('mailto:nobody'), false);
    }

    public function testBlocksDisallowedScheme(): void
    {
        CurlSimulator::setDns(['93.184.216.34']);

        $this->expectException(RequestException::class);
        (new SsrfGuard())->assertAllowed(Uri::parse('ftp://example.com/'), false);
    }

    public function testBlocksPrivateAddress(): void
    {
        CurlSimulator::setDns(['127.0.0.1']);

        $this->expectException(SsrfException::class);
        (new SsrfGuard())->assertAllowed(Uri::parse('https://internal.test/'), false);
    }

    public function testBlocksPrivateRangeTenDot(): void
    {
        CurlSimulator::setDns(['10.0.0.5']);

        $this->expectException(SsrfException::class);
        (new SsrfGuard())->assertAllowed(Uri::parse('https://internal.test/'), false);
    }

    public function testBlocksUnresolvableHost(): void
    {
        CurlSimulator::setDns(false);

        $this->expectException(SsrfException::class);
        (new SsrfGuard())->assertAllowed(Uri::parse('https://nope.invalid/'), false);
    }

    public function testAllowPrivateNetworkBypassesResolution(): void
    {
        CurlSimulator::setDns(['127.0.0.1']);

        $this->expectNotToPerformAssertions();
        (new SsrfGuard())->assertAllowed(Uri::parse('https://internal.test/'), true);
    }

    public function testCustomAllowedSchemesAreLowercased(): void
    {
        CurlSimulator::setDns(['93.184.216.34']);

        $this->expectNotToPerformAssertions();
        (new SsrfGuard(['HTTPS', 'FTP']))->assertAllowed(Uri::parse('ftp://example.com/'), false);
    }

    public function testAllowedSchemesReturnedLowercased(): void
    {
        self::assertSame(['https', 'ftp'], (new SsrfGuard(['HTTPS', 'FTP']))->allowedSchemes());
    }
}
