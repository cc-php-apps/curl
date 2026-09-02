<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Cookie\Cookie;
use CloudCastle\Curl\Cookie\CookieJar;
use CloudCastle\Curl\Exception\CurlException;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CookieJar::class)]
final class CookieJarTest extends TestCase
{
    public function testStoreAndCount(): void
    {
        $jar = new CookieJar();
        $jar->store(new Cookie('a', 'b', 'example.com'));

        self::assertSame(1, $jar->count());
        self::assertCount(1, $jar->all());
    }

    public function testSetFromResponseParsesCookies(): void
    {
        $jar = new CookieJar();
        $headers = new Headers(['Set-Cookie' => ['sid=abc; Path=/', 'pref=dark; Path=/']]);
        $jar->setFromResponse(Uri::parse('https://example.com/'), $headers, 1_000);

        self::assertSame(2, $jar->count());
    }

    public function testSetFromResponseSkipsInvalid(): void
    {
        $jar = new CookieJar();
        $jar->setFromResponse(Uri::parse('https://example.com/'), new Headers(['Set-Cookie' => 'invalid']), 1_000);

        self::assertSame(0, $jar->count());
    }

    public function testSetFromResponseRemovesExpired(): void
    {
        $jar = new CookieJar();
        $jar->store(new Cookie('sid', 'old', 'example.com', '/'));
        $headers = new Headers(['Set-Cookie' => 'sid=new; Max-Age=-1']);
        $jar->setFromResponse(Uri::parse('https://example.com/'), $headers, 1_000);

        self::assertSame(0, $jar->count());
    }

    public function testCookieHeaderReturnsApplicable(): void
    {
        $jar = new CookieJar();
        $jar->store(new Cookie('a', '1', 'example.com', '/'));
        $jar->store(new Cookie('b', '2', 'other.test', '/'));

        self::assertSame('a=1', $jar->cookieHeader(Uri::parse('https://example.com/'), 0));
    }

    public function testCookieHeaderEmptyWhenNoneMatch(): void
    {
        $jar = new CookieJar();
        $jar->store(new Cookie('a', '1', 'other.test', '/'));

        self::assertSame('', $jar->cookieHeader(Uri::parse('https://example.com/'), 0));
    }

    public function testSetFromResponseSkipsInvalidThenStoresValid(): void
    {
        $jar = new CookieJar();
        $headers = new Headers(['Set-Cookie' => ['invalid-no-equals', 'sid=x; Path=/']]);
        $jar->setFromResponse(Uri::parse('https://example.com/'), $headers, 1_000);

        self::assertSame(1, $jar->count());
        self::assertSame('sid', $jar->all()[0]->name());
    }

    public function testSetFromResponseSkipsExpiredThenStoresValid(): void
    {
        $jar = new CookieJar();
        $headers = new Headers(['Set-Cookie' => ['old=x; Max-Age=-1', 'new=y; Path=/']]);
        $jar->setFromResponse(Uri::parse('https://example.com/'), $headers, 1_000);

        self::assertSame(1, $jar->count());
        self::assertSame('new', $jar->all()[0]->name());
    }

    public function testCookieHeaderUsesProvidedNow(): void
    {
        $jar = new CookieJar();
        $jar->store(new Cookie('a', '1', 'example.com', '/', 100));

        self::assertSame('a=1', $jar->cookieHeader(Uri::parse('https://example.com/'), 50));
        self::assertSame('', $jar->cookieHeader(Uri::parse('https://example.com/'), 150));
    }

    public function testSetFromResponseUsesProvidedNow(): void
    {
        $jar = new CookieJar();
        $headers = new Headers(['Set-Cookie' => 'a=1; Max-Age=100']);
        $jar->setFromResponse(Uri::parse('https://example.com/'), $headers, 1_000);

        self::assertSame('a=1', $jar->cookieHeader(Uri::parse('https://example.com/'), 1_050));
        self::assertSame('', $jar->cookieHeader(Uri::parse('https://example.com/'), 1_200));
    }

    public function testClear(): void
    {
        $jar = new CookieJar();
        $jar->store(new Cookie('a', '1', 'example.com'));
        $jar->clear();

        self::assertSame(0, $jar->count());
    }

    public function testClearSessionKeepsPersistent(): void
    {
        $jar = new CookieJar();
        $jar->store(new Cookie('session', '1', 'example.com', '/'));
        $jar->store(new Cookie('persist', '2', 'example.com', '/', 9_999_999_999));
        $jar->clearSession();

        self::assertSame(1, $jar->count());
        self::assertSame('persist', $jar->all()[0]->name());
    }

    public function testSaveAndLoadPersistentCookies(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'jar');

        try {
            $jar = new CookieJar();
            $jar->store(new Cookie('persist', 'v', 'example.com', '/', 9_999_999_999));
            $jar->store(new Cookie('session', 'v', 'example.com', '/'));
            $jar->saveTo($path);

            $loaded = new CookieJar();
            $loaded->loadFrom($path);

            self::assertSame(1, $loaded->count());
            self::assertSame('persist', $loaded->all()[0]->name());
        } finally {
            @unlink($path);
        }
    }

    public function testSaveToUnwritablePathThrows(): void
    {
        $this->expectException(CurlException::class);
        (new CookieJar())->saveTo('/no/such/dir/jar.json');
    }

    public function testSaveToThrowsOnUnencodableCookie(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'jar');
        $jar = new CookieJar();
        $jar->store(new Cookie('a', "\xB1\x31", 'example.com', '/', 9_999_999_999));

        try {
            $this->expectException(\CloudCastle\Curl\Exception\JsonException::class);
            $jar->saveTo($path);
        } finally {
            @unlink($path);
        }
    }

    public function testLoadFromMissingFileThrows(): void
    {
        $this->expectException(CurlException::class);
        (new CookieJar())->loadFrom('/no/such/file.json');
    }

    public function testLoadFromInvalidJsonThrows(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'jar');
        file_put_contents($path, 'not-json{');

        try {
            $this->expectException(\CloudCastle\Curl\Exception\JsonException::class);
            (new CookieJar())->loadFrom($path);
        } finally {
            @unlink($path);
        }
    }
}
