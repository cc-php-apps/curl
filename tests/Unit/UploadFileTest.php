<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\RequestException;
use CloudCastle\Curl\UploadFile;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(UploadFile::class)]
final class UploadFileTest extends TestCase
{
    private string $file = '';

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->file = (string) tempnam(sys_get_temp_dir(), 'curlupload');
        file_put_contents($this->file, 'payload');
    }

    #[\Override]
    protected function tearDown(): void
    {
        if ($this->file !== '' && is_file($this->file)) {
            unlink($this->file);
        }

        parent::tearDown();
    }

    public function testFromPathBuildsCurlFile(): void
    {
        $curlFile = UploadFile::fromPath($this->file, 'application/pdf', 'report.pdf')->toCurlFile();

        self::assertInstanceOf(\CURLFile::class, $curlFile);
        self::assertSame($this->file, $curlFile->getFilename());
        self::assertSame('application/pdf', $curlFile->getMimeType());
        self::assertSame('report.pdf', $curlFile->getPostFilename());
    }

    public function testFromPathDefaultsMimeAndNameToEmpty(): void
    {
        $curlFile = UploadFile::fromPath($this->file)->toCurlFile();

        self::assertInstanceOf(\CURLFile::class, $curlFile);
        self::assertSame('', $curlFile->getMimeType());
        self::assertSame('', $curlFile->getPostFilename());
    }

    public function testFromPathRejectsUnreadableFile(): void
    {
        $this->expectException(RequestException::class);
        UploadFile::fromPath('/no/such/file');
    }

    public function testFromPathRejectsDirectory(): void
    {
        $this->expectException(RequestException::class);
        UploadFile::fromPath(sys_get_temp_dir());
    }

    public function testFromStringBuildsCurlStringFile(): void
    {
        $curlFile = UploadFile::fromString('in-memory', 'note.txt', 'text/plain')->toCurlFile();

        self::assertInstanceOf(\CURLStringFile::class, $curlFile);
        self::assertSame('in-memory', $curlFile->data);
        self::assertSame('note.txt', $curlFile->postname);
        self::assertSame('text/plain', $curlFile->mime);
    }

    public function testFromStringDefaultsMimeToOctetStream(): void
    {
        $curlFile = UploadFile::fromString('bytes', 'blob.bin')->toCurlFile();

        self::assertInstanceOf(\CURLStringFile::class, $curlFile);
        self::assertSame('application/octet-stream', $curlFile->mime);
    }
}
