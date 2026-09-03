<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\ResponseFormatException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ResponseFormatException::class)]
final class ResponseFormatExceptionTest extends TestCase
{
    public function testParseFailedBuildsMessageWithFormatAndReason(): void
    {
        $exception = ResponseFormatException::parseFailed('XML', 'unexpected token');

        self::assertStringContainsString('XML', $exception->getMessage());
        self::assertStringContainsString('unexpected token', $exception->getMessage());
        self::assertSame(0, $exception->getCode());
        self::assertNull($exception->getPrevious());
    }

    public function testParseFailedKeepsPreviousThrowable(): void
    {
        $previous = new \RuntimeException('boom');

        $exception = ResponseFormatException::parseFailed('YAML', 'boom', $previous);

        self::assertSame($previous, $exception->getPrevious());
    }

    public function testAmbiguousMentionsBothFormats(): void
    {
        $exception = ResponseFormatException::ambiguous('json', 'xml');

        self::assertStringContainsString('json', $exception->getMessage());
        self::assertStringContainsString('xml', $exception->getMessage());
        self::assertSame(0, $exception->getCode());
    }
}
