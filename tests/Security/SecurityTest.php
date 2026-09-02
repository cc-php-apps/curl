<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Security;

use CloudCastle\Curl\Auth;
use CloudCastle\Curl\Body;
use CloudCastle\Curl\Client;
use CloudCastle\Curl\CurlCommandExporter;
use CloudCastle\Curl\Exception\RequestException;
use CloudCastle\Curl\Exception\SsrfException;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\RequestOptions;
use CloudCastle\Curl\Security\Redactor;
use CloudCastle\Curl\Tests\Support\CurlSimulator;
use CloudCastle\Curl\Tests\Support\SimulatedTestCase;
use CloudCastle\Curl\Tls;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * Проверки безопасности: защита от SSRF, маскирование секретов, безопасные
 * значения по умолчанию и ограничение размера ответа.
 */
#[CoversNothing]
final class SecurityTest extends SimulatedTestCase
{
    public function testBlocksRedirectToInternalNetwork(): void
    {
        CurlSimulator::setDns(['127.0.0.1']);

        $this->expectException(SsrfException::class);
        Client::create()->request('https://internal.test/')->get();
    }

    public function testBlocksLoopbackLiteral(): void
    {
        $this->expectException(SsrfException::class);
        Client::create()->request('https://127.0.0.1/admin')->get();
    }

    public function testBlocksLinkLocalMetadataEndpoint(): void
    {
        $this->expectException(SsrfException::class);
        Client::create()->request('http://169.254.169.254/latest/meta-data/')->get();
    }

    public function testRejectsNonHttpScheme(): void
    {
        CurlSimulator::setDns(['93.184.216.34']);

        $this->expectException(RequestException::class);
        Client::create()->request('file:///etc/passwd')->get();
    }

    public function testSecretsNeverAppearInExportedCommand(): void
    {
        $request = new Request(
            'POST',
            Uri::parse('https://user:pass@api.test/'),
            new Headers(['Authorization' => 'Bearer supersecret']),
            Body::json(['token' => 'anothersecret']),
            Auth::basic('admin', 'hunter2'),
        );
        $command = (new CurlCommandExporter())->export($request);

        self::assertStringNotContainsString('supersecret', $command);
        self::assertStringNotContainsString('hunter2', $command);
        self::assertStringNotContainsString('pass@', $command);
    }

    public function testRedactorRemovesConfiguredSecrets(): void
    {
        $redactor = (new Redactor())->withSecret('token-value');

        self::assertStringNotContainsString('token-value', $redactor->redactString('leaked token-value here'));
    }

    public function testDefaultTlsVerificationIsOn(): void
    {
        self::assertTrue((new RequestOptions())->tls()->verifiesPeer());
        self::assertTrue((new RequestOptions())->tls()->verifiesHost());
    }

    public function testInsecureTlsIsOptIn(): void
    {
        self::assertFalse(Tls::insecure()->verifiesPeer());
    }

    public function testForeignDomainCannotSetCookie(): void
    {
        $cookie = \CloudCastle\Curl\Cookie\CookieParser::parse(
            'sid=x; Domain=evil.test',
            Uri::parse('https://bank.test/'),
            0,
        );

        self::assertNull($cookie);
    }

    public function testResponseSizeLimitEnforced(): void
    {
        CurlSimulator::setDns(['93.184.216.34']);
        CurlSimulator::queueResponse(200, [], str_repeat('A', 5_000));

        $this->expectException(\CloudCastle\Curl\Exception\ResponseSizeException::class);
        Client::create()->request('https://example.com/')->withMaxResponseSize(1_000)->get();
    }

    public function testUploadRejectsUnreadablePath(): void
    {
        $this->expectException(RequestException::class);
        Body::fromFile('/no/such/upload/file');
    }
}
