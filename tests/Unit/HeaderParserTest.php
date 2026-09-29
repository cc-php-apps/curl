<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Handler\HeaderParser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(HeaderParser::class)]
final class HeaderParserTest extends TestCase
{
    public function testParsesStatusAndHeaders(): void
    {
        $head = HeaderParser::parse([
            "HTTP/1.1 200 OK\r\n",
            "Content-Type: text/plain\r\n",
            "X-A: 1\r\n",
            "\r\n",
        ]);

        self::assertSame(200, $head['status']);
        self::assertSame('OK', $head['reason']);
        self::assertSame('text/plain', $head['headers']->first('content-type'));
        self::assertSame('1', $head['headers']->first('x-a'));
    }

    public function testUsesLastBlockForRedirectChains(): void
    {
        $head = HeaderParser::parse([
            "HTTP/1.1 100 Continue\r\n",
            "\r\n",
            "HTTP/2 201 \r\n",
            "Location: /done\r\n",
            "\r\n",
        ]);

        self::assertSame(201, $head['status']);
        self::assertSame('/done', $head['headers']->first('location'));
    }

    public function testStatusWithoutReason(): void
    {
        $head = HeaderParser::parse(["HTTP/1.1 204\r\n", "\r\n"]);

        self::assertSame(204, $head['status']);
        self::assertSame('', $head['reason']);
    }

    public function testIgnoresLinesWithoutColon(): void
    {
        $head = HeaderParser::parse([
            "HTTP/1.1 200 OK\r\n",
            "garbage line\r\n",
            "X-A: 1\r\n",
            "\r\n",
        ]);

        self::assertFalse($head['headers']->has('garbage line'));
        self::assertSame('1', $head['headers']->first('x-a'));
    }

    public function testIgnoresEmptyHeaderName(): void
    {
        $head = HeaderParser::parse([
            "HTTP/1.1 200 OK\r\n",
            ": novalue\r\n",
            "\r\n",
        ]);

        self::assertTrue($head['headers']->isEmpty());
    }

    public function testEmptyInputYieldsZeroStatus(): void
    {
        $head = HeaderParser::parse([]);

        self::assertSame(0, $head['status']);
        self::assertSame('', $head['reason']);
        self::assertTrue($head['headers']->isEmpty());
    }

    public function testReasonTrimmedOfCarriageReturn(): void
    {
        $head = HeaderParser::parse(["HTTP/1.1 200 OK\r\n"]);

        self::assertSame('OK', $head['reason']);
    }

    public function testStatusLineMustBeAtLineStart(): void
    {
        $head = HeaderParser::parse([
            "HTTP/1.1 204 No Content\r\n",
            "X-Trace: HTTP/1.1 200 OK\r\n",
            "\r\n",
        ]);

        self::assertSame(204, $head['status']);
        self::assertSame('HTTP/1.1 200 OK', $head['headers']->first('x-trace'));
    }

    public function testHeaderValueTrimmed(): void
    {
        $head = HeaderParser::parse(["X-A:   spaced value  \r\n"]);

        self::assertSame('spaced value', $head['headers']->first('x-a'));
    }

    public function testHeaderValueWithoutSpaceAfterColon(): void
    {
        $head = HeaderParser::parse(["X-A:1\r\n"]);

        self::assertSame('1', $head['headers']->first('x-a'));
    }

    public function testHeaderNameTrimmedBeforeColon(): void
    {
        $head = HeaderParser::parse(["X-Spaced : value\r\n"]);

        self::assertTrue($head['headers']->has('X-Spaced'));
        self::assertSame('value', $head['headers']->first('X-Spaced'));
    }

    public function testRepeatedHeadersGroupCaseInsensitivelyUnderFirstName(): void
    {
        $head = HeaderParser::parse([
            "HTTP/1.1 200 OK\r\n",
            "Set-Cookie: a=1\r\n",
            "set-cookie: b=2\r\n",
            "Set-Cookie: c=3\r\n",
            "\r\n",
        ]);

        self::assertSame(['Set-Cookie' => ['a=1', 'b=2', 'c=3']], $head['headers']->all());
    }

    public function testNumericHeaderNameIsKept(): void
    {
        $head = HeaderParser::parse(["HTTP/1.1 200 OK\r\n", "123: x\r\n", "\r\n"]);

        self::assertSame(['x'], $head['headers']->get('123'));
    }

    public function testStatusMustFollowProtocolAtLineStart(): void
    {
        $head = HeaderParser::parse([
            "HTTP/1.1 204 No Content\r\n",
            "HTTP/x HTTP/1.1 500 Broken\r\n",
            "\r\n",
        ]);

        self::assertSame(204, $head['status']);
        self::assertSame('No Content', $head['reason']);
    }
}
