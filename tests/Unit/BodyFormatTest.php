<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\BodyFormat;
use CloudCastle\Curl\Exception\ResponseFormatException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(BodyFormat::class)]
final class BodyFormatTest extends TestCase
{
    public function testFromContentTypeRecognisesFormats(): void
    {
        self::assertSame(BodyFormat::Json, BodyFormat::fromContentType('application/json; charset=utf-8'));
        self::assertSame(BodyFormat::Xml, BodyFormat::fromContentType('text/xml'));
        self::assertSame(BodyFormat::Xml, BodyFormat::fromContentType('application/xhtml+xml'));
        self::assertSame(BodyFormat::Yaml, BodyFormat::fromContentType('application/x-yaml'));
        self::assertSame(BodyFormat::Neon, BodyFormat::fromContentType('application/x-neon'));
    }

    public function testFromContentTypeIsCaseInsensitive(): void
    {
        self::assertSame(BodyFormat::Json, BodyFormat::fromContentType('Application/JSON'));
    }

    public function testFromContentTypeReturnsNullForUnknown(): void
    {
        self::assertNull(BodyFormat::fromContentType('text/plain'));
        self::assertNull(BodyFormat::fromContentType(''));
    }

    public function testFromContentSniffsJsonAndXml(): void
    {
        self::assertSame(BodyFormat::Json, BodyFormat::fromContent('  {"a":1}'));
        self::assertSame(BodyFormat::Json, BodyFormat::fromContent('[1,2,3]'));
        self::assertSame(BodyFormat::Xml, BodyFormat::fromContent('<root><a>1</a></root>'));
    }

    public function testFromContentIgnoresYamlNeonAndPlainText(): void
    {
        self::assertNull(BodyFormat::fromContent('a: 1'));      // YAML не угадываем по содержимому
        self::assertNull(BodyFormat::fromContent('just text'));
        self::assertNull(BodyFormat::fromContent(''));
        self::assertNull(BodyFormat::fromContent('   '));
    }

    public function testFromContentRejectsInvalidStructuredMarkers(): void
    {
        self::assertNull(BodyFormat::fromContent('{ broken json'));
        self::assertNull(BodyFormat::fromContent('<broken xml'));
    }

    public function testFromContentIgnoresValidJsonScalarWithoutStructureMarker(): void
    {
        // «123» — валидный JSON-скаляр, но без маркера объекта/массива не считается JSON
        self::assertNull(BodyFormat::fromContent('123'));
        self::assertNull(BodyFormat::fromContent('true'));
    }

    public function testDetectAgreesOnHeaderAndContent(): void
    {
        self::assertSame(BodyFormat::Json, BodyFormat::detect('application/json', '{"a":1}'));
    }

    public function testDetectUsesHeaderWhenContentSilent(): void
    {
        self::assertSame(BodyFormat::Yaml, BodyFormat::detect('application/x-yaml', 'a: 1'));
    }

    public function testDetectUsesContentWhenHeaderSilent(): void
    {
        self::assertSame(BodyFormat::Json, BodyFormat::detect('text/plain', '{"a":1}'));
    }

    public function testDetectReturnsNullWhenNothingRecognised(): void
    {
        self::assertNull(BodyFormat::detect('text/plain', 'just text'));
    }

    public function testDetectThrowsOnConflict(): void
    {
        $this->expectException(ResponseFormatException::class);
        BodyFormat::detect('application/json', '<root/>');
    }
}
