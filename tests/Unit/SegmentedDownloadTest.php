<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Client;
use CloudCastle\Curl\Exception\CurlException;
use CloudCastle\Curl\Exception\HttpStatusException;
use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\SegmentedDownload;
use CloudCastle\Curl\Tests\Support\CurlSimulator;
use CloudCastle\Curl\Tests\Support\SimulatedTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(SegmentedDownload::class)]
final class SegmentedDownloadTest extends SimulatedTestCase
{
    private string $path = '';

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        CurlSimulator::setDns(['93.184.216.34']);
        CurlSimulator::recordHistory();
        $this->path = (string) tempnam(sys_get_temp_dir(), 'seg');
    }

    #[\Override]
    protected function tearDown(): void
    {
        if (is_file($this->path)) {
            unlink($this->path);
        }

        parent::tearDown();
    }

    public function testFileIsAssembledFromRanges(): void
    {
        CurlSimulator::queueResponse(200, ['Accept-Ranges' => 'BYTES', 'Content-Length' => '10']);
        CurlSimulator::queueResponse(206, [], 'abc');
        CurlSimulator::queueResponse(206, [], 'def');
        CurlSimulator::queueResponse(206, [], 'ghi');
        CurlSimulator::queueResponse(206, [], 'j');
        CurlSimulator::splitBody(1);

        $written = (new SegmentedDownload(new Client()))->download('https://example.com/f', $this->path);

        self::assertSame(10, $written);
        self::assertSame('abcdefghij', file_get_contents($this->path));
        self::assertSame(['bytes=0-2', 'bytes=3-5', 'bytes=6-8', 'bytes=9-9'], $this->ranges());
        self::assertTrue(CurlSimulator::resourcesBalanced());
    }

    public function testSegmentsCompletingOutOfOrderLandAtTheirOffsets(): void
    {
        CurlSimulator::queueResponse(200, ['Accept-Ranges' => 'bytes', 'Content-Length' => '5']);
        CurlSimulator::queueResponse(206, [], 'e');
        CurlSimulator::queueResponse(206, [], 'cd');
        CurlSimulator::queueResponse(206, [], 'ab');
        CurlSimulator::completeInReverse();

        self::assertSame(5, (new SegmentedDownload(new Client()))->download('https://example.com/f', $this->path));
        self::assertSame(['bytes=0-1', 'bytes=2-3', 'bytes=4-4'], $this->ranges());
        self::assertSame('abcde', file_get_contents($this->path));
    }

    public function testSegmentCountIsConfigurable(): void
    {
        CurlSimulator::queueResponse(200, ['Accept-Ranges' => 'bytes', 'Content-Length' => '2']);
        CurlSimulator::queueResponse(206, [], 'a');
        CurlSimulator::queueResponse(206, [], 'b');

        self::assertSame(2, (new SegmentedDownload(new Client(), 2))->download('https://example.com/f', $this->path));
        self::assertSame(['bytes=0-0', 'bytes=1-1'], $this->ranges());
        self::assertSame('ab', file_get_contents($this->path));
    }

    public function testSmallFileIsDownloadedWhole(): void
    {
        CurlSimulator::queueResponse(200, ['Accept-Ranges' => 'bytes', 'Content-Length' => '3']);
        CurlSimulator::queueResponse(200, [], 'xyz');
        CurlSimulator::splitBody(1);

        self::assertSame(3, (new SegmentedDownload(new Client()))->download('https://example.com/f', $this->path));
        self::assertSame('xyz', file_get_contents($this->path));
        self::assertSame([], $this->ranges());
        self::assertTrue(CurlSimulator::resourcesBalanced());
    }

    public function testServerWithoutRangesIsDownloadedWhole(): void
    {
        CurlSimulator::queueResponse(200, ['Accept-Ranges' => 'none', 'Content-Length' => '100']);
        CurlSimulator::queueResponse(200, [], 'whole');

        self::assertSame(5, (new SegmentedDownload(new Client()))->download('https://example.com/f', $this->path));
        self::assertSame('whole', file_get_contents($this->path));
    }

    public function testWholeDownloadFailureIsReported(): void
    {
        CurlSimulator::queueResponse(200);
        CurlSimulator::queueResponse(500);

        try {
            (new SegmentedDownload(new Client()))->download('https://example.com/f', $this->path);
            self::fail('Ожидалась ошибка статуса.');
        } catch (HttpStatusException) {
            self::assertTrue(CurlSimulator::resourcesBalanced());
        }
    }

    public function testHeadFailureIsReported(): void
    {
        CurlSimulator::queueResponse(404);

        $this->expectException(HttpStatusException::class);
        (new SegmentedDownload(new Client()))->download('https://example.com/f', $this->path);
    }

    public function testSegmentWithoutPartialContentFails(): void
    {
        CurlSimulator::queueResponse(200, ['Accept-Ranges' => 'bytes', 'Content-Length' => '2']);
        CurlSimulator::queueResponse(206, [], 'a');
        CurlSimulator::queueResponse(200, [], 'ab');

        try {
            (new SegmentedDownload(new Client(), 2))->download('https://example.com/f', $this->path);
            self::fail('Ожидалась ошибка части файла.');
        } catch (CurlException $e) {
            self::assertStringContainsString('https://example.com/f', $e->getMessage());
            self::assertNull($e->getPrevious());
            self::assertTrue(CurlSimulator::resourcesBalanced());
        }
    }

    public function testSegmentTransportErrorIsChained(): void
    {
        CurlSimulator::queueResponse(200, ['Accept-Ranges' => 'bytes', 'Content-Length' => '2']);
        CurlSimulator::queueError(CURLE_COULDNT_CONNECT, 'refused');
        CurlSimulator::queueResponse(206, [], 'b');

        try {
            (new SegmentedDownload(new Client(), 2))->download('https://example.com/f', $this->path);
            self::fail('Ожидалась ошибка части файла.');
        } catch (CurlException $e) {
            self::assertInstanceOf(NetworkException::class, $e->getPrevious());
        }
    }

    public function testUnwritableDestinationFails(): void
    {
        CurlSimulator::queueResponse(200, ['Accept-Ranges' => 'bytes', 'Content-Length' => '8']);

        $this->expectException(CurlException::class);
        $this->expectExceptionMessage('/missing-dir/file');
        (new SegmentedDownload(new Client()))->download(
            'https://example.com/f',
            sys_get_temp_dir() . '/missing-dir/file',
        );
    }

    /**
     * @return list<string>
     */
    private function lines(mixed $headers): array
    {
        return \is_array($headers) ? array_values(
            array_map(static fn (mixed $line): string => \is_string($line) ? $line : '', $headers),
        ) : [];
    }

    /**
     * @return list<string>
     */
    private function ranges(): array
    {
        $ranges = [];

        foreach (CurlSimulator::optionsHistory() as $options) {
            foreach ($this->lines($options[CURLOPT_HTTPHEADER] ?? null) as $line) {
                if (str_starts_with($line, 'Range: ')) {
                    $ranges[] = substr($line, 7);
                }
            }
        }

        return $ranges;
    }
}
