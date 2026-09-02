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
}
