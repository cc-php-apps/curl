<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\RequestException;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Uri::class)]
final class UriTest extends TestCase
{
    public function testParsesAllComponents(): void
    {
        $uri = Uri::parse('https://user:pass@Example.COM:8443/a/b?x=1#frag');

        self::assertSame('https', $uri->scheme());
        self::assertSame('example.com', $uri->host());
        self::assertSame(8443, $uri->port());
        self::assertSame('user:pass', $uri->userInfo());
        self::assertSame('/a/b', $uri->path());
        self::assertSame('x=1', $uri->query());
    }

    public function testUserWithoutPassword(): void
    {
        $uri = Uri::parse('https://user@example.com/');

        self::assertSame('user', $uri->userInfo());
    }

    public function testMissingPortIsNull(): void
    {
        self::assertNull(Uri::parse('https://example.com/')->port());
    }

    public function testEffectivePortUsesExplicitPort(): void
    {
        self::assertSame(8443, Uri::parse('https://example.com:8443/')->effectivePort());
    }

    public function testEffectivePortDefaultsToHttpsPort(): void
    {
        self::assertSame(443, Uri::parse('https://example.com/')->effectivePort());
    }

    public function testEffectivePortDefaultsToHttpPort(): void
    {
        self::assertSame(80, Uri::parse('http://example.com/')->effectivePort());
    }

    public function testMalformedUrlThrows(): void
    {
        $this->expectException(RequestException::class);
        Uri::parse('http://:80');
    }

    public function testToStringRoundTripsFullUri(): void
    {
        $url = 'https://user:pass@example.com:8443/a?x=1#frag';

        self::assertSame($url, (string) Uri::parse($url));
    }

    public function testToStringKeepsEmptyPath(): void
    {
        self::assertSame('https://example.com', (string) Uri::parse('https://example.com'));
    }

    public function testParseLowercasesScheme(): void
    {
        self::assertSame('https', Uri::parse('HTTPS://example.com/')->scheme());
    }

    public function testWithQueryParamsMergesWithExisting(): void
    {
        $uri = Uri::parse('https://example.com/?a=1')->withQueryParams(['b' => 'two', 'c' => 3]);

        self::assertSame('a=1&b=two&c=3', $uri->query());
    }

    public function testWithQueryParamsOntoEmptyQuery(): void
    {
        $uri = Uri::parse('https://example.com/')->withQueryParams(['b' => 'two']);

        self::assertSame('b=two', $uri->query());
    }

    public function testWithQueryParamsEmptyKeepsOriginal(): void
    {
        $uri = Uri::parse('https://example.com/?a=1')->withQueryParams([]);

        self::assertSame('a=1', $uri->query());
    }

    public function testResolveLowercasesNewHost(): void
    {
        self::assertSame('cdn.test', Uri::parse('https://example.com/a')->resolve('//CDN.TEST/x')->host());
    }

    public function testResolveResetsUserInfoOnNewAuthority(): void
    {
        $resolved = Uri::parse('https://user:pass@example.com/a')->resolve('//cdn.test/x');

        self::assertSame('', $resolved->userInfo());
    }

    public function testResolveKeepsUserInfoOnSameAuthorityPath(): void
    {
        $resolved = Uri::parse('https://user:pass@example.com/a')->resolve('/b');

        self::assertSame('user:pass', $resolved->userInfo());
    }

    public function testResolveTakesPortFromNewAuthority(): void
    {
        self::assertSame(1234, Uri::parse('https://example.com:80/a')->resolve('//cdn.test:1234/x')->port());
    }

    public function testResolveKeepsPortOnRelativePath(): void
    {
        self::assertSame(8443, Uri::parse('https://example.com:8443/a')->resolve('/b')->port());
    }

    public function testResolveKeepsFragmentFromLocation(): void
    {
        self::assertStringContainsString('#frag', (string) Uri::parse('https://example.com/a')->resolve('/b#frag'));
    }

    public function testResolveRelativeAgainstEmptyBasePath(): void
    {
        self::assertSame('https://example.com/rel', (string) Uri::parse('https://example.com')->resolve('rel'));
    }

    public function testWithoutUserInfoStripsCredentials(): void
    {
        $uri = Uri::parse('https://user:pass@example.com/')->withoutUserInfo();

        self::assertSame('', $uri->userInfo());
        self::assertStringNotContainsString('user', (string) $uri);
    }

    public function testWithoutUserInfoReturnsSameWhenAbsent(): void
    {
        $uri = Uri::parse('https://example.com/');

        self::assertSame($uri, $uri->withoutUserInfo());
    }

    public function testResolveMalformedLocationThrows(): void
    {
        $this->expectException(RequestException::class);
        Uri::parse('https://example.com/')->resolve('http://:80');
    }

    public function testResolveAbsoluteUrl(): void
    {
        $base = Uri::parse('https://example.com/a/b');

        self::assertSame('https://other.test/x', (string) $base->resolve('https://other.test/x'));
    }

    public function testResolveAbsolutePath(): void
    {
        $base = Uri::parse('https://example.com/a/b?y=1');

        self::assertSame('https://example.com/c', (string) $base->resolve('/c'));
    }

    public function testResolveRelativePath(): void
    {
        $base = Uri::parse('https://example.com/a/b');

        self::assertSame('https://example.com/a/c', (string) $base->resolve('c'));
    }

    public function testResolveRemovesDotSegments(): void
    {
        $base = Uri::parse('https://example.com/a/b/');

        self::assertSame('https://example.com/a/x', (string) $base->resolve('../x'));
    }

    public function testResolveProtocolRelative(): void
    {
        $base = Uri::parse('https://example.com/a');

        self::assertSame('https://cdn.test/x', (string) $base->resolve('//cdn.test/x'));
    }

    public function testResolveQueryOnly(): void
    {
        $base = Uri::parse('https://example.com/a/b?old=1');
        $resolved = $base->resolve('?new=2');

        self::assertSame('new=2', $resolved->query());
        self::assertSame('/a/b', $resolved->path());
    }
}
