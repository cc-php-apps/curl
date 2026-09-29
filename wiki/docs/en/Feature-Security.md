[🇷🇺 Русский](../ru/Feature-Security.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Security.md) · [🇫🇷 Français](../fr/Feature-Security.md) · [🇪🇸 Español](../es/Feature-Security.md) · [🇮🇹 Italiano](../it/Feature-Security.md)

# Security

Besides [SSRF protection](Feature-Ssrf.md), the package closes several other typical
HTTP client risks.

## Secret redaction

When a request is exported as a `curl` command and in error messages, sensitive
data (`Authorization`, tokens, passwords in URLs, cookies) is replaced with `***` —
it is safe to write to logs.

```php
use CloudCastle\Curl\Curl;

echo Curl::request('https://api.example.com')
    ->withBearerToken('very-secret-token')
    ->toCurlCommand();   // Authorization is redacted
```

## mTLS and certificate pinning

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\Tls;

$tls = new Tls(
    clientCert: '/path/client.pem',
    clientKey: '/path/client.key',
    pinnedPublicKey: 'sha256//BASE64…',
);

Curl::request('https://secure.example.com')->withTls($tls)->get();
```

## Response size limit

The response is capped while it is still being received — protection against memory exhaustion
by an untrusted server. When the limit is exceeded, a `ResponseSizeException` is thrown.

```php
Curl::request($url)->withMaxResponseSize(5 * 1024 * 1024)->get(); // 5 MB
```

## Secure TLS by default

Certificate and host verification is enabled by default; disabling it
(`withoutTlsVerification()`) is for debugging only.

## Lifecycle (redaction)

```mermaid
flowchart LR
    A[request with secrets] --> B{export or error?}
    B -->|toCurlCommand| C[Redactor: replace secrets with ***]
    B -->|exception| C
    C --> D[safe string for logs]
    A -->|real exchange| E[secrets go only to the target host]
```

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| mTLS (client certificate) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | tie: 4 |
| Public key pinning | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 2 |
| SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| Secret redaction in logs and errors | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Response size limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | tie: 2 |
| Minimum TLS version | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 3 |
| Server certificate chain | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 2 |
| **Total** | **7/7** | 2/7 | 5/7 | 0/7 | 0/7 | 1/7 | 1/7 | 5/7 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Security.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Security.md) · [🇫🇷 Français](../fr/Feature-Security.md) · [🇪🇸 Español](../es/Feature-Security.md) · [🇮🇹 Italiano](../it/Feature-Security.md)
