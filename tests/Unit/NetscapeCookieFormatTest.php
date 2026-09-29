<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Cookie\Cookie;
use CloudCastle\Curl\Cookie\CookieJar;
use CloudCastle\Curl\Cookie\NetscapeCookieFormat;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(NetscapeCookieFormat::class)]
final class NetscapeCookieFormatTest extends TestCase
{
    public function testExportsAllCookieFlags(): void
    {
        $jar = new CookieJar();
        $jar->store(new Cookie('sid', 'abc', 'example.com', '/', 2_000_000_000, true, true, false));
        $jar->store(new Cookie('lang', 'ru', 'host.example', '/docs', null, false, false, true));

        self::assertSame(
            "# Netscape HTTP Cookie File\n"
            . "#HttpOnly_.example.com\tTRUE\t/\tTRUE\t2000000000\tsid\tabc\n"
            . "host.example\tFALSE\t/docs\tFALSE\t0\tlang\tru\n",
            NetscapeCookieFormat::export($jar),
        );
    }

    public function testExportOfEmptyJar(): void
    {
        self::assertSame("# Netscape HTTP Cookie File\n", NetscapeCookieFormat::export(new CookieJar()));
    }

    public function testImportsCurlCookieFile(): void
    {
        $content = "# Netscape HTTP Cookie File\r\n"
            . "\r\n"
            . "#HttpOnly_.Example.COM\tTRUE\t/\tTRUE\t2000000000\tsid\tabc\r\n"
            . "host.example\tFALSE\t/docs\tFALSE\t0\tlang\tru\n"
            . "# comment\tlooks\tlike\ta\tcookie\tbut\tno\n"
            . "broken\tline\n"
            . "old.example\tFALSE\t/\tFALSE\t100\texpired\tx\n"
            . "edge.example\tFALSE\t/\tFALSE\t1000\tedge\tstill";
        $jar = new CookieJar();

        self::assertSame(3, NetscapeCookieFormat::import($content, $jar, 999));

        $cookies = [];

        foreach ($jar->all() as $cookie) {
            $cookies[$cookie->name()] = $cookie->toArray();
        }

        self::assertSame([
            'name' => 'sid',
            'value' => 'abc',
            'domain' => 'example.com',
            'path' => '/',
            'expires' => 2_000_000_000,
            'secure' => true,
            'httpOnly' => true,
            'hostOnly' => false,
        ], $cookies['sid']);
        self::assertSame([
            'name' => 'lang',
            'value' => 'ru',
            'domain' => 'host.example',
            'path' => '/docs',
            'expires' => null,
            'secure' => false,
            'httpOnly' => false,
            'hostOnly' => true,
        ], $cookies['lang']);
        self::assertSame(1000, $cookies['edge']['expires']);
        self::assertArrayNotHasKey('expired', $cookies);
    }

    public function testImportUsesCurrentTimeByDefault(): void
    {
        $jar = new CookieJar();
        $content = "a.example\tFALSE\t/\tFALSE\t" . (time() - 10) . "\told\tx\n"
            . "a.example\tFALSE\t/\tFALSE\t" . (time() + 3600) . "\tfresh\ty\n";

        self::assertSame(1, NetscapeCookieFormat::import($content, $jar));
        self::assertSame('fresh', $jar->all()[0]->name());
    }

    public function testRoundTrip(): void
    {
        $jar = new CookieJar();
        $jar->store(new Cookie('k', 'v=1', 'example.org', '/p', 2_100_000_000, true, false, true));
        $copy = new CookieJar();

        NetscapeCookieFormat::import(NetscapeCookieFormat::export($jar), $copy, 0);

        self::assertEquals($jar->all(), $copy->all());
    }
}
