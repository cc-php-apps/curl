<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Body;
use CloudCastle\Curl\Exception\JsonException;
use CloudCastle\Curl\Exception\RequestException;
use CloudCastle\Curl\UploadFile;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Body::class)]
final class BodyTest extends TestCase
{
    private string $file = '';

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->file = (string) tempnam(sys_get_temp_dir(), 'curlbody');
        file_put_contents($this->file, 'file-content');
    }

    #[\Override]
    protected function tearDown(): void
    {
        if ($this->file !== '' && is_file($this->file)) {
            unlink($this->file);
        }

        parent::tearDown();
    }

    public function testNoneIsEmpty(): void
    {
        $body = Body::none();

        self::assertNull($body->postFields());
        self::assertNull($body->contentType());
        self::assertNull($body->uploadFile());
        self::assertSame(0, $body->size());
        self::assertSame('', $body->preview());
        self::assertFalse($body->isMultipart());
    }

    public function testRawWithContentType(): void
    {
        $body = Body::raw('hello', 'text/plain');

        self::assertSame('hello', $body->postFields());
        self::assertSame('text/plain', $body->contentType());
        self::assertSame(5, $body->size());
    }

    public function testRawWithoutContentType(): void
    {
        self::assertNull(Body::raw('hi')->contentType());
    }

    public function testJsonEncodes(): void
    {
        $body = Body::json(['a' => 1]);

        self::assertSame('{"a":1}', $body->postFields());
        self::assertSame('application/json', $body->contentType());
    }

    public function testJsonThrowsOnInvalid(): void
    {
        $this->expectException(JsonException::class);
        Body::json("\xB1\x31");
    }

    public function testJsonUsesNoFlagsByDefault(): void
    {
        self::assertSame('{"a":"<b>"}', Body::json(['a' => '<b>'])->postFields());
    }

    public function testJsonAppliesGivenFlagsToEscapeTags(): void
    {
        $encoded = Body::json(['a' => '<b>'], JSON_HEX_TAG)->postFields();

        self::assertIsString($encoded);
        self::assertStringNotContainsString('<b>', $encoded);
        self::assertStringContainsString('u003C', $encoded);
    }

    public function testFormEncodes(): void
    {
        $body = Body::form(['a' => '1', 'b' => 'two words']);
        $fields = $body->postFields();

        self::assertSame('application/x-www-form-urlencoded', $body->contentType());
        self::assertIsString($fields);
        self::assertStringContainsString('a=1', $fields);
        self::assertStringContainsString('b=two+words', $fields);
    }

    public function testMultipartWithFieldsAndFile(): void
    {
        $body = Body::multipart(['name' => 'value'], ['upload' => $this->file]);

        self::assertTrue($body->isMultipart());
        self::assertNull($body->contentType());
        $fields = $body->postFields();
        self::assertIsArray($fields);
        self::assertArrayHasKey('upload', $fields);
        self::assertInstanceOf(\CURLFile::class, $fields['upload']);
    }

    public function testMultipartRejectsUnreadableFile(): void
    {
        $this->expectException(RequestException::class);
        Body::multipart([], ['x' => '/no/such/file']);
    }

    public function testMultipartRejectsDirectory(): void
    {
        $this->expectException(RequestException::class);
        Body::multipart([], ['x' => sys_get_temp_dir()]);
    }

    public function testMultipartPreviewListsFieldsAndFiles(): void
    {
        $preview = Body::multipart(['a' => '1'], ['f' => $this->file])->preview();

        self::assertStringContainsString('a=1', $preview);
        self::assertStringContainsString('f=@' . $this->file, $preview);
    }

    public function testMultipartSpreadsListIntoIndexedFields(): void
    {
        $body = Body::multipart([], ['docs' => [$this->file, $this->file], 'avatar' => $this->file]);
        $fields = $body->postFields();

        self::assertIsArray($fields);
        self::assertArrayHasKey('docs[0]', $fields);
        self::assertArrayHasKey('docs[1]', $fields);
        self::assertInstanceOf(\CURLFile::class, $fields['docs[0]']);
        self::assertInstanceOf(\CURLFile::class, $fields['docs[1]']);
        // поле после списка не должно теряться при переходе к следующей итерации
        self::assertArrayHasKey('avatar', $fields);
    }

    public function testMultipartAcceptsUploadFileWithMimeAndName(): void
    {
        $body = Body::multipart([], ['doc' => UploadFile::fromPath($this->file, 'application/pdf', 'report.pdf')]);
        $fields = $body->postFields();

        self::assertIsArray($fields);
        self::assertInstanceOf(\CURLFile::class, $fields['doc']);
        self::assertSame('application/pdf', $fields['doc']->getMimeType());
        self::assertSame('report.pdf', $fields['doc']->getPostFilename());
    }

    public function testMultipartAcceptsInMemoryFile(): void
    {
        $body = Body::multipart([], ['blob' => UploadFile::fromString('bytes', 'blob.bin', 'text/plain')]);
        $fields = $body->postFields();

        self::assertIsArray($fields);
        self::assertInstanceOf(\CURLStringFile::class, $fields['blob']);
        self::assertSame('bytes', $fields['blob']->data);
    }

    public function testMultipartPreviewListsInMemoryFileByName(): void
    {
        $preview = Body::multipart([], ['blob' => UploadFile::fromString('bytes', 'blob.bin')])->preview();

        self::assertStringContainsString('blob=@blob.bin', $preview);
    }

    public function testMultipartRejectsUnreadableFileInList(): void
    {
        $this->expectException(RequestException::class);
        Body::multipart([], ['docs' => [$this->file, '/no/such/file']]);
    }

    public function testFromFileStreamsUpload(): void
    {
        $body = Body::fromFile($this->file, 'application/octet-stream');

        self::assertSame($this->file, $body->uploadFile());
        self::assertSame('application/octet-stream', $body->contentType());
        self::assertSame(strlen('file-content'), $body->size());
        self::assertSame('@' . $this->file, $body->preview());
    }

    public function testFromFileRejectsUnreadable(): void
    {
        $this->expectException(RequestException::class);
        Body::fromFile('/no/such/file');
    }

    public function testFromFileRejectsDirectory(): void
    {
        $this->expectException(RequestException::class);
        Body::fromFile(sys_get_temp_dir());
    }

    public function testPreviewTruncatesFromStart(): void
    {
        $preview = Body::raw('ABCDEFGHIJKLMNOP')->preview(4);

        self::assertSame('ABCD…', $preview);
    }

    public function testPreviewKeepsShortBody(): void
    {
        self::assertSame('short', Body::raw('short')->preview(10));
    }

    public function testPreviewDefaultLimitBoundary(): void
    {
        self::assertSame(2048, strlen(Body::raw(str_repeat('x', 2048))->preview()));
        self::assertSame(2048 + strlen('…'), strlen(Body::raw(str_repeat('x', 2049))->preview()));
    }

    public function testPreviewExactLimitNotTruncated(): void
    {
        self::assertSame('xxxxx', Body::raw('xxxxx')->preview(5));
    }
}
