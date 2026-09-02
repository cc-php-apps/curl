<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Cookie\Cookie;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Cookie::class)]
final class CookieTest extends TestCase
{
    public function testAccessors(): void
    {
        $cookie = new Cookie('sid', 'abc', 'example.com', '/app', 1_000, true, true, false);

        self::assertSame('sid', $cookie->name());
        self::assertSame('abc', $cookie->value());
        self::assertSame('example.com', $cookie->domain());
        self::assertSame('/app', $cookie->path());
        self::assertSame(1_000, $cookie->expires());
        self::assertSame('example.com;/app;sid', $cookie->storageKey());
        self::assertSame('sid=abc', $cookie->toHeaderPair());
    }

    public function testSessionCookieHasNoExpiry(): void
    {
        self::assertTrue((new Cookie('a', 'b', 'x'))->isSession());
        self::assertFalse((new Cookie('a', 'b', 'x', '/', 10))->isSession());
    }

    public function testExpiry(): void
    {
        $cookie = new Cookie('a', 'b', 'x', '/', 100);

        self::assertTrue($cookie->isExpired(100));
        self::assertTrue($cookie->isExpired(101));
        self::assertFalse($cookie->isExpired(99));
        self::assertFalse((new Cookie('a', 'b', 'x'))->isExpired(999_999));
    }

    public function testMatchesHostAndPath(): void
    {
        $cookie = new Cookie('a', 'b', 'example.com', '/app');

        self::assertTrue($cookie->matches(Uri::parse('https://example.com/app'), 0));
        self::assertTrue($cookie->matches(Uri::parse('https://example.com/app/sub'), 0));
        self::assertFalse($cookie->matches(Uri::parse('https://example.com/other'), 0));
    }

    public function testMatchesSubdomainWhenNotHostOnly(): void
    {
        $cookie = new Cookie('a', 'b', 'example.com', '/', null, false, false, false);

        self::assertTrue($cookie->matches(Uri::parse('https://api.example.com/'), 0));
    }

    public function testHostOnlyRejectsSubdomain(): void
    {
        $cookie = new Cookie('a', 'b', 'example.com', '/', null, false, false, true);

        self::assertFalse($cookie->matches(Uri::parse('https://api.example.com/'), 0));
        self::assertTrue($cookie->matches(Uri::parse('https://example.com/'), 0));
    }

    public function testSecureCookieRequiresHttps(): void
    {
        $cookie = new Cookie('a', 'b', 'example.com', '/', null, true);

        self::assertFalse($cookie->matches(Uri::parse('http://example.com/'), 0));
        self::assertTrue($cookie->matches(Uri::parse('https://example.com/'), 0));
    }

    public function testExpiredCookieNeverMatches(): void
    {
        $cookie = new Cookie('a', 'b', 'example.com', '/', 50);

        self::assertFalse($cookie->matches(Uri::parse('https://example.com/'), 100));
    }

    public function testPathBoundaryMatching(): void
    {
        $cookie = new Cookie('a', 'b', 'example.com', '/app');

        self::assertFalse($cookie->matches(Uri::parse('https://example.com/application'), 0));
    }

    public function testPathWithTrailingSlash(): void
    {
        $cookie = new Cookie('a', 'b', 'example.com', '/app/');

        self::assertTrue($cookie->matches(Uri::parse('https://example.com/app/x'), 0));
    }

    public function testEmptyRequestPathTreatedAsRoot(): void
    {
        $cookie = new Cookie('a', 'b', 'example.com', '/');

        self::assertTrue($cookie->matches(Uri::parse('https://example.com'), 0));
    }

    public function testDefaultFlags(): void
    {
        $cookie = new Cookie('a', 'b', 'example.com', '/');

        self::assertTrue($cookie->matches(Uri::parse('http://example.com/'), 0));
        self::assertTrue($cookie->matches(Uri::parse('https://api.example.com/'), 0));
        self::assertFalse($cookie->toArray()['httpOnly']);
        self::assertFalse($cookie->toArray()['secure']);
        self::assertFalse($cookie->toArray()['hostOnly']);
    }

    public function testDomainRequiresDotSeparatedBoundary(): void
    {
        $cookie = new Cookie('a', 'b', 'example.com', '/', null, false, false, false);

        self::assertFalse($cookie->matches(Uri::parse('https://evilexample.com/'), 0));
    }

    public function testArrayRoundTrip(): void
    {
        $cookie = new Cookie('sid', 'abc', 'example.com', '/app', 1_000, true, true, true);
        $restored = Cookie::fromArray($cookie->toArray());

        self::assertSame($cookie->storageKey(), $restored->storageKey());
        self::assertSame($cookie->value(), $restored->value());
        self::assertSame($cookie->expires(), $restored->expires());
    }
}
