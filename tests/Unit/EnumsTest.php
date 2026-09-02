<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\RequestException;
use CloudCastle\Curl\HttpMethod;
use CloudCastle\Curl\HttpVersion;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(HttpMethod::class)]
#[CoversClass(HttpVersion::class)]
final class EnumsTest extends TestCase
{
    public function testNormalizeUppercasesAndTrims(): void
    {
        self::assertSame('GET', HttpMethod::normalize('  get '));
    }

    public function testNormalizeAllowsCustomMethod(): void
    {
        self::assertSame('PROPFIND', HttpMethod::normalize('propfind'));
    }

    public function testNormalizeRejectsEmpty(): void
    {
        $this->expectException(RequestException::class);
        HttpMethod::normalize('   ');
    }

    public function testNormalizeRejectsInvalidCharacters(): void
    {
        $this->expectException(RequestException::class);
        HttpMethod::normalize('GET POST');
    }

    public function testAllowsBody(): void
    {
        self::assertTrue(HttpMethod::Post->allowsBody());
        self::assertTrue(HttpMethod::Put->allowsBody());
        self::assertTrue(HttpMethod::Patch->allowsBody());
        self::assertTrue(HttpMethod::Delete->allowsBody());
        self::assertFalse(HttpMethod::Get->allowsBody());
        self::assertFalse(HttpMethod::Head->allowsBody());
    }

    public function testHttpVersionCurlValueDistinctForKnown(): void
    {
        self::assertSame(CURL_HTTP_VERSION_NONE, HttpVersion::Default->curlValue());
        self::assertSame(CURL_HTTP_VERSION_1_0, HttpVersion::Http10->curlValue());
        self::assertSame(CURL_HTTP_VERSION_1_1, HttpVersion::Http11->curlValue());
        self::assertSame(CURL_HTTP_VERSION_2_0, HttpVersion::Http2->curlValue());
    }

    public function testHttpVersionCurlValueForOptionalVersions(): void
    {
        $expectedPrior = defined('CURL_HTTP_VERSION_2_PRIOR_KNOWLEDGE')
            ? CURL_HTTP_VERSION_2_PRIOR_KNOWLEDGE
            : CURL_HTTP_VERSION_2_0;
        $expectedHttp3 = defined('CURL_HTTP_VERSION_3') ? CURL_HTTP_VERSION_3 : CURL_HTTP_VERSION_2_0;

        self::assertSame($expectedPrior, HttpVersion::Http2PriorKnowledge->curlValue());
        self::assertSame($expectedHttp3, HttpVersion::Http3->curlValue());
    }
}
