<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Timing;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Timing::class)]
final class TimingTest extends TestCase
{
    public function testDefaultsZero(): void
    {
        $timing = new Timing();

        self::assertSame(0.0, $timing->namelookup());
        self::assertSame(0.0, $timing->connect());
        self::assertSame(0.0, $timing->appConnect());
        self::assertSame(0.0, $timing->preTransfer());
        self::assertSame(0.0, $timing->startTransfer());
        self::assertSame(0.0, $timing->total());
        self::assertSame(0.0, $timing->redirect());
    }

    public function testFromCurlInfoReadsAllPhases(): void
    {
        $timing = Timing::fromCurlInfo([
            'namelookup_time' => 0.1,
            'connect_time' => 0.2,
            'appconnect_time' => 0.3,
            'pretransfer_time' => 0.4,
            'starttransfer_time' => 0.5,
            'total_time' => 0.6,
            'redirect_time' => 0.7,
        ]);

        self::assertSame(0.1, $timing->namelookup());
        self::assertSame(0.2, $timing->connect());
        self::assertSame(0.3, $timing->appConnect());
        self::assertSame(0.4, $timing->preTransfer());
        self::assertSame(0.5, $timing->startTransfer());
        self::assertSame(0.6, $timing->total());
        self::assertSame(0.7, $timing->redirect());
    }

    public function testFromCurlInfoDefaultsMissingOrNonNumeric(): void
    {
        $timing = Timing::fromCurlInfo(['total_time' => 'not-a-number']);

        self::assertSame(0.0, $timing->total());
        self::assertSame(0.0, $timing->connect());
    }

    public function testFromCurlInfoCastsIntegerString(): void
    {
        $timing = Timing::fromCurlInfo(['total_time' => '2']);

        self::assertSame(2.0, $timing->total());
    }

    public function testToArray(): void
    {
        $timing = Timing::fromCurlInfo(['total_time' => 1.0]);

        self::assertSame([
            'namelookup' => 0.0,
            'connect' => 0.0,
            'appconnect' => 0.0,
            'pretransfer' => 0.0,
            'starttransfer' => 0.0,
            'total' => 1.0,
            'redirect' => 0.0,
        ], $timing->toArray());
    }
}
