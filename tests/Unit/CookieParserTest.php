<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Cookie\CookieParser;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CookieParser::class)]
final class CookieParserTest extends TestCase
{
    private function uri(string $url = 'https://example.com/dir/page'): Uri
    {
        return Uri::parse($url);
    }

    public function testParsesSimpleCookie(): void
    {
        $cookie = CookieParser::parse('sid=abc', $this->uri(), 1_000);

        self::assertNotNull($cookie);
        self::assertSame('sid', $cookie->name());
        self::assertSame('abc', $cookie->value());
        self::assertSame('example.com', $cookie->domain());
        self::assertSame('/dir', $cookie->path());
        self::assertTrue($cookie->isSession());
    }

    public function testRejectsWithoutEquals(): void
    {
        self::assertNull(CookieParser::parse('novalue', $this->uri(), 0));
    }

    public function testRejectsEmptyName(): void
    {
        self::assertNull(CookieParser::parse('=value', $this->uri(), 0));
    }

    public function testParsesAttributes(): void
    {
        $cookie = CookieParser::parse('sid=abc; Path=/custom; Secure; HttpOnly', $this->uri(), 0);

        self::assertNotNull($cookie);
        self::assertSame('/custom', $cookie->path());
        self::assertTrue($cookie->matches(Uri::parse('https://example.com/custom'), 0));
    }

    public function testMaxAgeOverridesExpires(): void
    {
        $cookie = CookieParser::parse('a=b; Max-Age=100; Expires=Wed, 01 Jan 2020 00:00:00 GMT', $this->uri(), 1_000);

        self::assertNotNull($cookie);
        self::assertSame(1_100, $cookie->expires());
    }

    public function testNegativeMaxAgeExpiresImmediately(): void
    {
        $cookie = CookieParser::parse('a=b; Max-Age=-1', $this->uri(), 1_000);

        self::assertNotNull($cookie);
        self::assertTrue($cookie->isExpired(1_000));
    }

    public function testExpiresParsed(): void
    {
        $cookie = CookieParser::parse('a=b; Expires=Wed, 01 Jan 2020 00:00:00 GMT', $this->uri(), 0);

        self::assertNotNull($cookie);
        self::assertSame(strtotime('Wed, 01 Jan 2020 00:00:00 GMT'), $cookie->expires());
    }

    public function testInvalidExpiresBecomesSession(): void
    {
        $cookie = CookieParser::parse('a=b; Expires=not-a-date', $this->uri(), 0);

        self::assertNotNull($cookie);
        self::assertTrue($cookie->isSession());
    }

    public function testDomainAttributeAccepted(): void
    {
        $cookie = CookieParser::parse('a=b; Domain=.example.com; Path=/', $this->uri(), 0);

        self::assertNotNull($cookie);
        self::assertSame('example.com', $cookie->domain());
        self::assertTrue($cookie->matches(Uri::parse('https://api.example.com/'), 0));
    }

    public function testForeignDomainRejected(): void
    {
        self::assertNull(CookieParser::parse('a=b; Domain=evil.test', $this->uri(), 0));
    }

    public function testDefaultPathForRootRequest(): void
    {
        $cookie = CookieParser::parse('a=b', Uri::parse('https://example.com/'), 0);

        self::assertNotNull($cookie);
        self::assertSame('/', $cookie->path());
    }

    public function testDefaultPathForEmptyRequestPath(): void
    {
        $cookie = CookieParser::parse('a=b', Uri::parse('https://example.com'), 0);

        self::assertNotNull($cookie);
        self::assertSame('/', $cookie->path());
    }

    public function testValueWithEqualsSign(): void
    {
        $cookie = CookieParser::parse('token=a=b=c', $this->uri(), 0);

        self::assertNotNull($cookie);
        self::assertSame('a=b=c', $cookie->value());
    }

    public function testTrimsWhitespaceAroundNameValueAndAttributes(): void
    {
        $cookie = CookieParser::parse('  sid = abc ;  Path = /custom ', $this->uri(), 0);

        self::assertNotNull($cookie);
        self::assertSame('sid', $cookie->name());
        self::assertSame('abc', $cookie->value());
        self::assertSame('/custom', $cookie->path());
    }

    public function testDomainLowercased(): void
    {
        $cookie = CookieParser::parse('a=b; Domain=EXAMPLE.COM; Path=/', $this->uri(), 0);

        self::assertNotNull($cookie);
        self::assertSame('example.com', $cookie->domain());
    }

    public function testDomainRequiresDotBoundary(): void
    {
        $cookie = CookieParser::parse('a=b; Domain=example.com; Path=/', $this->uri(), 0);

        self::assertNotNull($cookie);
        self::assertFalse($cookie->matches(Uri::parse('https://notexample.com/'), 0));
    }

    public function testDomainAcceptsSubdomainRequest(): void
    {
        $cookie = CookieParser::parse('a=b; Domain=example.com', Uri::parse('https://api.example.com/'), 0);

        self::assertNotNull($cookie);
        self::assertSame('example.com', $cookie->domain());
    }

    public function testDomainRejectsSuffixWithoutDotBoundary(): void
    {
        $cookie = CookieParser::parse('a=b; Domain=example.com', Uri::parse('https://notexample.com/'), 0);

        self::assertNull($cookie);
    }

    public function testNoDomainIsHostOnly(): void
    {
        $cookie = CookieParser::parse('a=b; Path=/', Uri::parse('https://example.com/'), 0);

        self::assertNotNull($cookie);
        self::assertFalse($cookie->matches(Uri::parse('https://api.example.com/'), 0));
    }

    public function testMaxAgeWithTrailingJunkIsSession(): void
    {
        $cookie = CookieParser::parse('a=b; Max-Age=12abc', $this->uri(), 1_000);

        self::assertNotNull($cookie);
        self::assertTrue($cookie->isSession());
    }

    public function testMaxAgeWithLeadingJunkIsSession(): void
    {
        $cookie = CookieParser::parse('a=b; Max-Age=x12', $this->uri(), 1_000);

        self::assertNotNull($cookie);
        self::assertTrue($cookie->isSession());
    }

    public function testPathAttributeMayContainEquals(): void
    {
        $cookie = CookieParser::parse('a=b; Path=/a=b', $this->uri(), 0);

        self::assertNotNull($cookie);
        self::assertSame('/a=b', $cookie->path());
    }

    public function testDefaultPathIsRequestDirectory(): void
    {
        $cookie = CookieParser::parse('a=b', Uri::parse('https://example.com/dir/sub/page'), 0);

        self::assertNotNull($cookie);
        self::assertSame('/dir/sub', $cookie->path());
    }

    public function testRelativePathAttributeUsesDefault(): void
    {
        $cookie = CookieParser::parse('a=b; Path=relative', Uri::parse('https://example.com/dir/page'), 0);

        self::assertNotNull($cookie);
        self::assertSame('/dir', $cookie->path());
    }
}
