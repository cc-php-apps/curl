<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Headers;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Headers::class)]
final class HeadersTest extends TestCase
{
    public function testConstructFromArrayAndCaseInsensitiveLookup(): void
    {
        $headers = new Headers(['Content-Type' => 'application/json']);

        self::assertTrue($headers->has('content-type'));
        self::assertSame('application/json', $headers->first('CONTENT-TYPE'));
    }

    public function testConstructAcceptsListValues(): void
    {
        $headers = new Headers(['X-Test' => ['a', 'b']]);

        self::assertSame(['a', 'b'], $headers->get('x-test'));
    }

    public function testHasFalseForUnknown(): void
    {
        self::assertFalse((new Headers())->has('x-none'));
    }

    public function testGetReturnsEmptyForUnknown(): void
    {
        self::assertSame([], (new Headers())->get('x-none'));
    }

    public function testFirstReturnsDefaultForUnknown(): void
    {
        self::assertSame('fallback', (new Headers())->first('x-none', 'fallback'));
        self::assertNull((new Headers())->first('x-none'));
    }

    public function testLineJoinsValuesWithComma(): void
    {
        $headers = (new Headers())->withAdded('Accept', 'a')->withAdded('Accept', 'b');

        self::assertSame('a, b', $headers->line('accept'));
    }

    public function testLineEmptyForUnknown(): void
    {
        self::assertSame('', (new Headers())->line('x-none'));
    }

    public function testWithReplacesExistingPreservingName(): void
    {
        $headers = (new Headers(['X-A' => 'one']))->with('x-a', 'two');

        self::assertSame(['two'], $headers->get('X-A'));
    }

    public function testWithAddedAppends(): void
    {
        $headers = (new Headers(['X-A' => 'one']))->withAdded('X-A', 'two');

        self::assertSame(['one', 'two'], $headers->get('X-A'));
    }

    public function testWithAddedListValue(): void
    {
        $headers = (new Headers())->withAdded('X-A', ['one', 'two']);

        self::assertSame(['one', 'two'], $headers->get('X-A'));
    }

    public function testWithoutRemoves(): void
    {
        $headers = (new Headers(['X-A' => 'one']))->without('x-a');

        self::assertFalse($headers->has('X-A'));
    }

    public function testWithoutUnknownIsNoop(): void
    {
        $headers = new Headers(['X-A' => 'one']);

        self::assertTrue($headers->without('x-b')->has('X-A'));
    }

    public function testAllKeepsOriginalNames(): void
    {
        $all = (new Headers(['Content-Type' => 'text/plain']))->all();

        self::assertArrayHasKey('Content-Type', $all);
    }

    public function testToLinesFormatsNameColonValue(): void
    {
        $lines = (new Headers(['X-A' => ['1', '2']]))->toLines();

        self::assertSame(['X-A: 1', 'X-A: 2'], $lines);
    }

    public function testIsEmpty(): void
    {
        self::assertTrue((new Headers())->isEmpty());
        self::assertFalse((new Headers(['X-A' => '1']))->isEmpty());
    }

    public function testImmutabilityOfWith(): void
    {
        $base = new Headers(['X-A' => '1']);
        $base->with('X-A', '2');

        self::assertSame(['1'], $base->get('X-A'));
    }

    public function testImmutabilityOfWithAdded(): void
    {
        $base = new Headers(['X-A' => '1']);
        $base->withAdded('X-A', '2');

        self::assertSame(['1'], $base->get('X-A'));
    }

    public function testImmutabilityOfWithout(): void
    {
        $base = new Headers(['X-A' => '1']);
        $base->without('X-A');

        self::assertTrue($base->has('X-A'));
    }

    public function testWithAddedPreservesDisplayName(): void
    {
        $headers = (new Headers(['X-Orig' => '1']))->withAdded('x-orig', '2');

        self::assertArrayHasKey('X-Orig', $headers->all());
    }

    public function testWithIsCaseInsensitive(): void
    {
        $headers = (new Headers(['Content-Type' => 'a']))->with('Content-Type', 'b');

        self::assertSame(['b'], $headers->get('content-type'));
        self::assertCount(1, $headers->all());
    }

    public function testWithoutIsCaseInsensitive(): void
    {
        $headers = (new Headers(['Content-Type' => 'a']))->without('CONTENT-TYPE');

        self::assertFalse($headers->has('content-type'));
    }

    public function testAllReturnsEveryHeader(): void
    {
        $all = (new Headers(['X-A' => '1', 'X-B' => '2']))->all();

        self::assertCount(2, $all);
        self::assertArrayHasKey('X-A', $all);
        self::assertArrayHasKey('X-B', $all);
    }

    public function testValuesStrippedOfCrlfAndTrimmed(): void
    {
        $headers = (new Headers())->withAdded('X-A', "a\r\nb ");

        self::assertSame(['ab'], $headers->get('X-A'));
    }

    public function testFromGroupsKeepsNamesOfAnyShapeAndNormalizesValues(): void
    {
        $headers = Headers::fromGroups([['X-A', [" 1\r\n", '2']], ['42', 'v']]);

        self::assertSame(['X-A' => ['1', '2'], '42' => ['v']], $headers->all());
        self::assertSame(['v'], $headers->get('42'));
    }
}
