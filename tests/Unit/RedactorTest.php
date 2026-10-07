<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Security\Redactor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Redactor::class)]
final class RedactorTest extends TestCase
{
    public function testDefaultSensitiveHeaders(): void
    {
        $redactor = new Redactor();

        self::assertTrue($redactor->isSensitiveHeader('Authorization'));
        self::assertTrue($redactor->isSensitiveHeader('cookie'));
        self::assertFalse($redactor->isSensitiveHeader('Accept'));
    }

    public function testExtraSensitiveHeaders(): void
    {
        $redactor = new Redactor(['X-Custom-Secret']);

        self::assertTrue($redactor->isSensitiveHeader('x-custom-secret'));
    }

    public function testRedactUrlRemovesCredentials(): void
    {
        $redactor = new Redactor();

        self::assertSame('https://***@example.com/p', $redactor->redactUrl('https://user:pass@example.com/p'));
    }

    public function testRedactUrlWithoutCredentialsUnchanged(): void
    {
        $redactor = new Redactor();

        self::assertSame('https://example.com/p', $redactor->redactUrl('https://example.com/p'));
    }

    public function testRedactHeaderValueMasksSensitive(): void
    {
        $redactor = new Redactor();

        self::assertSame(Redactor::MASK, $redactor->redactHeaderValue('Authorization', 'Bearer x'));
        self::assertSame('text/plain', $redactor->redactHeaderValue('Content-Type', 'text/plain'));
    }

    public function testWithSecretRedactsString(): void
    {
        $redactor = (new Redactor())->withSecret('s3cr3t');

        self::assertSame('token=' . Redactor::MASK, $redactor->redactString('token=s3cr3t'));
    }

    public function testWithSecretAccumulatesSecrets(): void
    {
        $redactor = (new Redactor())->withSecret('alpha')->withSecret('beta');
        $masked = $redactor->redactString('alpha and beta');

        self::assertStringNotContainsString('alpha', $masked);
        self::assertStringNotContainsString('beta', $masked);
    }

    public function testWithSecretEmptyIsNoop(): void
    {
        $redactor = (new Redactor())->withSecret('');

        self::assertSame('unchanged', $redactor->redactString('unchanged'));
    }

    public function testRedactStringWithoutSecretsUnchanged(): void
    {
        self::assertSame('plain', (new Redactor())->redactString('plain'));
    }

    public function testRedactHeadersMasksSensitiveAndKeepsOthers(): void
    {
        $redactor = (new Redactor())->withSecret('leak');
        $headers = new Headers(['Authorization' => 'Bearer t', 'X-Note' => 'has leak inside']);
        $safe = $redactor->redactHeaders($headers);

        self::assertSame(Redactor::MASK, $safe->first('Authorization'));
        self::assertSame('has ' . Redactor::MASK . ' inside', $safe->first('X-Note'));
    }

    public function testWithSecretIsImmutable(): void
    {
        $base = new Redactor();
        $base->withSecret('x');

        self::assertSame('x', $base->redactString('x'));
    }

    public function testRedactLogMasksHeadersUrlsAndSecrets(): void
    {
        $redactor = (new Redactor(['X-ClickHouse-Key']))->withSecret('pw');
        $log = "* Trying https://user:pw@host/\n> POST /?password=pw HTTP/1.1\r\n"
            . "> X-ClickHouse-Key: k1\r\nX-ClickHouse-User: default\r\n< authorization:\tBearer t\r\n"
            . "see http://a:b@c and ftp://x@y/\n";

        self::assertSame(
            "* Trying https://***@host/\n> POST /?password=*** HTTP/1.1\r\n"
                . "> X-ClickHouse-Key: ***\r\nX-ClickHouse-User: default\r\n< authorization:\t***\r\n"
                . "see http://***@c and ftp://***@y/\n",
            $redactor->redactLog($log),
        );
        self::assertSame('Trying: plain', (new Redactor())->redactLog('Trying: plain'));
    }
}
