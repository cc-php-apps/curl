<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\HttpVersion;
use CloudCastle\Curl\Proxy;
use CloudCastle\Curl\RequestOptions;
use CloudCastle\Curl\Retry\RetryPolicy;
use CloudCastle\Curl\Tls;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(RequestOptions::class)]
final class RequestOptionsTest extends TestCase
{
    public function testSafeDefaults(): void
    {
        $options = new RequestOptions();

        self::assertSame(30.0, $options->timeout());
        self::assertSame(10.0, $options->connectTimeout());
        self::assertTrue($options->followsRedirects());
        self::assertSame(5, $options->maxRedirects());
        self::assertTrue($options->stripsAuthOnRedirect());
        self::assertTrue($options->autoReferer());
        self::assertSame(HttpVersion::Default, $options->httpVersion());
        self::assertTrue($options->decompresses());
        self::assertTrue($options->ssrfProtection());
        self::assertFalse($options->allowsPrivateNetwork());
        self::assertSame(33_554_432, $options->maxResponseSize());
        self::assertNull($options->proxy());
        self::assertNull($options->forceIpVersion());
        self::assertNull($options->share());
        self::assertSame([], $options->resolve());
        self::assertSame(0, $options->retry()->maxRetries());
        self::assertTrue($options->tls()->verifiesPeer());
    }

    public function testWithChangesSingleField(): void
    {
        $options = (new RequestOptions())->with(timeout: 5.0);

        self::assertSame(5.0, $options->timeout());
        self::assertSame(10.0, $options->connectTimeout());
    }

    public function testWithChangesEveryField(): void
    {
        $proxy = new Proxy('p:1');
        $options = (new RequestOptions())->with(
            timeout: 1.0,
            connectTimeout: 2.0,
            followRedirects: false,
            maxRedirects: 9,
            stripAuthOnRedirect: false,
            autoReferer: false,
            httpVersion: HttpVersion::Http2,
            decompress: false,
            ssrfProtection: false,
            allowPrivateNetwork: true,
            maxResponseSize: 42,
            retry: new RetryPolicy(3),
            tls: Tls::insecure(),
            proxy: $proxy,
            forceIpVersion: CURL_IPRESOLVE_V4,
            resolve: ['example.com:443:93.184.216.34'],
        );

        self::assertSame(['example.com:443:93.184.216.34'], $options->resolve());
        self::assertSame(1.0, $options->timeout());
        self::assertSame(2.0, $options->connectTimeout());
        self::assertFalse($options->followsRedirects());
        self::assertSame(9, $options->maxRedirects());
        self::assertFalse($options->stripsAuthOnRedirect());
        self::assertFalse($options->autoReferer());
        self::assertSame(HttpVersion::Http2, $options->httpVersion());
        self::assertFalse($options->decompresses());
        self::assertFalse($options->ssrfProtection());
        self::assertTrue($options->allowsPrivateNetwork());
        self::assertSame(42, $options->maxResponseSize());
        self::assertSame(3, $options->retry()->maxRetries());
        self::assertFalse($options->tls()->verifiesPeer());
        self::assertSame($proxy, $options->proxy());
        self::assertSame(CURL_IPRESOLVE_V4, $options->forceIpVersion());
    }

    public function testWithOverridesExistingObjectFields(): void
    {
        $shareA = new \CloudCastle\Curl\ShareHandle();
        $shareB = new \CloudCastle\Curl\ShareHandle();

        try {
            $base = (new RequestOptions())->with(
                proxy: new Proxy('old:1'),
                forceIpVersion: CURL_IPRESOLVE_V6,
                share: $shareA,
            );
            $newProxy = new Proxy('new:2');
            $changed = $base->with(proxy: $newProxy, forceIpVersion: CURL_IPRESOLVE_V4, share: $shareB);

            self::assertSame($newProxy, $changed->proxy());
            self::assertSame(CURL_IPRESOLVE_V4, $changed->forceIpVersion());
            self::assertSame($shareB, $changed->share());
        } finally {
            $shareA->close();
            $shareB->close();
        }
    }

    public function testWithClearProxy(): void
    {
        $options = (new RequestOptions())->with(proxy: new Proxy('p:1'));
        $cleared = $options->with(clearProxy: true);

        self::assertNull($cleared->proxy());
    }

    public function testWithKeepsProxyWhenNotClearing(): void
    {
        $proxy = new Proxy('p:1');
        $options = (new RequestOptions())->with(proxy: $proxy)->with(timeout: 3.0);

        self::assertSame($proxy, $options->proxy());
    }

    public function testWithIsImmutable(): void
    {
        $base = new RequestOptions();
        $base->with(timeout: 99.0);

        self::assertSame(30.0, $base->timeout());
    }
}
