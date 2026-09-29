<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\RequestException;
use CloudCastle\Curl\Stream\MultipartEncoder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(MultipartEncoder::class)]
final class MultipartEncoderTest extends TestCase
{
    public function testEncodesFieldsAndFiles(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'mp');
        self::assertIsString($path);
        file_put_contents($path, 'FILE');
        $encoder = new MultipartEncoder('BOUND');

        $body = $encoder->encode([
            'plain' => 'value',
            7 => 'numeric',
            'disk' => new \CURLFile($path, 'text/plain', 'a"b\\c.txt'),
            'memory' => new \CURLStringFile('MEM', 'm.bin', ''),
        ]);
        unlink($path);

        self::assertSame('multipart/form-data; boundary=BOUND', $encoder->contentType());
        self::assertSame(
            "--BOUND\r\nContent-Disposition: form-data; name=\"plain\"\r\n\r\nvalue\r\n"
            . "--BOUND\r\nContent-Disposition: form-data; name=\"7\"\r\n\r\nnumeric\r\n"
            . "--BOUND\r\nContent-Disposition: form-data; name=\"disk\"; filename=\"a\\\"b\\\\c.txt\"\r\n"
            . "Content-Type: text/plain\r\n\r\nFILE\r\n"
            . "--BOUND\r\nContent-Disposition: form-data; name=\"memory\"; filename=\"m.bin\"\r\n"
            . "Content-Type: application/octet-stream\r\n\r\nMEM\r\n"
            . "--BOUND--\r\n",
            $body,
        );
    }

    public function testEmptyForm(): void
    {
        self::assertSame("--B--\r\n", (new MultipartEncoder('B'))->encode([]));
    }

    public function testRandomBoundaryIsUnique(): void
    {
        $first = MultipartEncoder::random()->contentType();
        $second = MultipartEncoder::random()->contentType();

        self::assertMatchesRegularExpression('~^multipart/form-data; boundary=----CloudCastle[0-9a-f]{24}$~', $first);
        self::assertNotSame($first, $second);
    }

    public function testRejectsLineBreakInName(): void
    {
        $this->expectException(RequestException::class);
        (new MultipartEncoder('B'))->encode(["evil\r\nX-Injected: 1" => 'v']);
    }

    public function testRejectsLineBreakInFilename(): void
    {
        $this->expectException(RequestException::class);
        (new MultipartEncoder('B'))->encode(['f' => new \CURLStringFile('x', "a\nb", 'text/plain')]);
    }

    public function testRejectsBareCarriageReturn(): void
    {
        $this->expectException(RequestException::class);
        (new MultipartEncoder('B'))->encode(["a\rb" => 'v']);
    }

    public function testUnreadableFileIsReported(): void
    {
        $this->expectException(RequestException::class);
        (new MultipartEncoder('B'))->encode(['f' => new \CURLFile('/nonexistent/file.bin')]);
    }
}
