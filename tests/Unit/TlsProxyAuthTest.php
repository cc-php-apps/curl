<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Auth;
use CloudCastle\Curl\Proxy;
use CloudCastle\Curl\Tls;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Tls::class)]
#[CoversClass(Proxy::class)]
#[CoversClass(Auth::class)]
final class TlsProxyAuthTest extends TestCase
{
    public function testTlsDefaultsVerify(): void
    {
        $tls = new Tls();

        self::assertTrue($tls->verifiesPeer());
        self::assertTrue($tls->verifiesHost());
        self::assertNull($tls->caBundle());
        self::assertNull($tls->caPath());
        self::assertNull($tls->clientCert());
        self::assertNull($tls->clientKey());
        self::assertNull($tls->clientKeyPassword());
        self::assertNull($tls->pinnedPublicKey());
        self::assertNull($tls->sslVersion());
    }

    public function testTlsInsecureDisablesVerification(): void
    {
        $tls = Tls::insecure();

        self::assertFalse($tls->verifiesPeer());
        self::assertFalse($tls->verifiesHost());
    }

    public function testTlsCustomValues(): void
    {
        $tls = new Tls(true, true, '/ca.pem', '/ca', '/cert.pem', '/key.pem', 'secret', 'sha256//abc', 6);

        self::assertSame('/ca.pem', $tls->caBundle());
        self::assertSame('/ca', $tls->caPath());
        self::assertSame('/cert.pem', $tls->clientCert());
        self::assertSame('/key.pem', $tls->clientKey());
        self::assertSame('secret', $tls->clientKeyPassword());
        self::assertSame('sha256//abc', $tls->pinnedPublicKey());
        self::assertSame(6, $tls->sslVersion());
    }

    public function testProxyBasics(): void
    {
        $proxy = new Proxy('proxy.test:8080');

        self::assertSame('proxy.test:8080', $proxy->url());
        self::assertNull($proxy->type());
        self::assertNull($proxy->credentials());
        self::assertFalse($proxy->tunnels());
    }

    public function testProxyWithCredentialsAndTunnel(): void
    {
        $proxy = new Proxy('proxy.test:8080', CURLPROXY_HTTP, 'user', 'pass', true);

        self::assertSame(CURLPROXY_HTTP, $proxy->type());
        self::assertSame('user:pass', $proxy->credentials());
        self::assertTrue($proxy->tunnels());
    }

    public function testProxyCredentialsWithoutPassword(): void
    {
        $proxy = new Proxy('proxy.test:8080', null, 'user');

        self::assertSame('user:', $proxy->credentials());
    }

    public function testProxySocks5Factory(): void
    {
        $proxy = Proxy::socks5('proxy.test:1080', 'user', 'pass');

        self::assertSame(CURLPROXY_SOCKS5_HOSTNAME, $proxy->type());
        self::assertSame('user:pass', $proxy->credentials());
    }

    public function testAuthBasic(): void
    {
        $auth = Auth::basic('user', 'pass');

        self::assertSame(CURLAUTH_BASIC, $auth->curlMethod());
        self::assertSame('user:pass', $auth->credentials());
        self::assertNull($auth->headerValue());
        self::assertSame('pass', $auth->secret());
    }

    public function testAuthDigestAndNtlm(): void
    {
        $digest = Auth::digest('user', 'pass');
        self::assertSame(CURLAUTH_DIGEST, $digest->curlMethod());
        self::assertSame('user:pass', $digest->credentials());
        self::assertSame('pass', $digest->secret());

        $ntlm = Auth::ntlm('user', 'pass');
        self::assertSame(CURLAUTH_NTLM, $ntlm->curlMethod());
        self::assertSame('user:pass', $ntlm->credentials());
        self::assertSame('pass', $ntlm->secret());
    }

    public function testAuthBearer(): void
    {
        $auth = Auth::bearer('token123');

        self::assertNull($auth->curlMethod());
        self::assertNull($auth->credentials());
        self::assertSame('Bearer token123', $auth->headerValue());
        self::assertSame('token123', $auth->secret());
    }
}
