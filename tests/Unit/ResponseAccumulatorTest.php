<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\CurlException;
use CloudCastle\Curl\Handler\ResponseAccumulator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ResponseAccumulator::class)]
final class ResponseAccumulatorTest extends TestCase
{
    public function testBuffersHeadersAndBodyInMemory(): void
    {
        $accumulator = new ResponseAccumulator(1024);

        self::assertSame(17, $accumulator->pushHeader("HTTP/1.1 200 OK\r\n"));
        self::assertSame(5, $accumulator->pushBody('hello'));

        self::assertSame(["HTTP/1.1 200 OK\r\n"], $accumulator->headerLines());
        self::assertSame('hello', $accumulator->body());
        self::assertFalse($accumulator->usesSink());
        self::assertFalse($accumulator->overflowed());
        $accumulator->close();
    }

    public function testOverflowAbortsAndSignals(): void
    {
        $accumulator = new ResponseAccumulator(4);

        self::assertSame(-1, $accumulator->pushBody('toolong'));
        self::assertTrue($accumulator->overflowed());
        self::assertSame('', $accumulator->body());
        $accumulator->close();
    }

    public function testExactlyMaxSizeIsNotOverflow(): void
    {
        $accumulator = new ResponseAccumulator(5);

        self::assertSame(5, $accumulator->pushBody('abcde'));
        self::assertFalse($accumulator->overflowed());
        self::assertSame('abcde', $accumulator->body());
        $accumulator->close();
    }

    public function testReceivedBytesAccumulateAcrossChunks(): void
    {
        $accumulator = new ResponseAccumulator(5);
        $accumulator->pushBody('abc');

        self::assertSame(-1, $accumulator->pushBody('def'));
        self::assertTrue($accumulator->overflowed());
        $accumulator->close();
    }

    public function testBodyConcatenatesChunks(): void
    {
        $accumulator = new ResponseAccumulator(1024);
        $accumulator->pushBody('ab');
        $accumulator->pushBody('cd');

        self::assertSame('abcd', $accumulator->body());
        $accumulator->close();
    }

    public function testDefaultTruncatesExistingFile(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'sink');
        file_put_contents($path, 'OLD-DATA');

        try {
            $accumulator = new ResponseAccumulator(1024, $path);
            $accumulator->pushBody('NEW');
            $accumulator->close();

            self::assertSame('NEW', (string) file_get_contents($path));
        } finally {
            @unlink($path);
        }
    }

    public function testWritesToFileSink(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'sink');

        try {
            $accumulator = new ResponseAccumulator(1024, $path);
            self::assertTrue($accumulator->usesSink());
            $accumulator->pushBody('abc');
            $accumulator->pushBody('def');
            $accumulator->close();

            self::assertSame('abcdef', (string) file_get_contents($path));
            self::assertSame('', $accumulator->body());
        } finally {
            @unlink($path);
        }
    }

    public function testAppendsToFileSinkOnResume(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'sink');
        file_put_contents($path, 'HEAD');

        try {
            $accumulator = new ResponseAccumulator(1024, $path, true);
            $accumulator->pushBody('TAIL');
            $accumulator->close();

            self::assertSame('HEADTAIL', (string) file_get_contents($path));
        } finally {
            @unlink($path);
        }
    }

    public function testTruncatesFileSinkWhenNotAppending(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'sink');
        file_put_contents($path, 'OLD-DATA');

        try {
            $accumulator = new ResponseAccumulator(1024, $path, false);
            $accumulator->pushBody('NEW');
            $accumulator->close();

            self::assertSame('NEW', (string) file_get_contents($path));
        } finally {
            @unlink($path);
        }
    }

    public function testWritesToCallableSink(): void
    {
        $captured = '';
        $sink = static function (string $chunk) use (&$captured): void {
            $captured .= $chunk;
        };
        $accumulator = new ResponseAccumulator(1024, $sink);

        self::assertTrue($accumulator->usesSink());
        $accumulator->pushBody('one');
        $accumulator->pushBody('two');
        $accumulator->close();

        self::assertSame('onetwo', $captured);
        self::assertSame('', $accumulator->body());
    }

    public function testUnopenableFileSinkThrows(): void
    {
        $this->expectException(CurlException::class);
        new ResponseAccumulator(1024, '/no/such/dir/file');
    }

    public function testCloseIsIdempotent(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'sink');

        try {
            $accumulator = new ResponseAccumulator(1024, $path);
            $accumulator->close();
            $accumulator->close();

            self::assertFalse($accumulator->overflowed());
        } finally {
            @unlink($path);
        }
    }

    public function testExceedsFlagsOverflowOnlyPastLimitAndStaysFlagged(): void
    {
        $accumulator = new ResponseAccumulator(10);

        self::assertFalse($accumulator->exceeds(10));
        self::assertFalse($accumulator->overflowed());
        self::assertTrue($accumulator->exceeds(11));
        self::assertTrue($accumulator->overflowed());
        self::assertTrue($accumulator->exceeds(0));
    }

    public function testFileStreamOnlyForFileSink(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'acc');

        try {
            $file = new ResponseAccumulator(10, $path);

            self::assertIsResource($file->fileStream());
            self::assertNull((new ResponseAccumulator(10))->fileStream());
            $chunks = new ResponseAccumulator(10, static fn (string $chunk): bool => $chunk !== '');

            self::assertNull($chunks->fileStream());
            $file->close();
            self::assertNull($file->fileStream());
        } finally {
            @unlink($path);
        }
    }
}
