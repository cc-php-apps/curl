[🇷🇺 Русский](../ru/Feature-Auth.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Auth.md) · [🇫🇷 Français](../fr/Feature-Auth.md) · [🇪🇸 Español](../es/Feature-Auth.md) · [🇮🇹 Italiano](../it/Feature-Auth.md)

# Authentication

## Why

Different APIs require different schemes: Basic, Bearer, Digest (RFC 7616), NTLM and WS-Security UsernameToken (WSSE). All are available uniformly; credentials are dropped automatically on a redirect to another host and redacted in errors, logs and the `curl` command export.

## How to use

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\WsseAuthMiddleware;

$client = Client::create();

$client->request('https://api.example.com/')->withBasicAuth('user', 'secret')->get();
$client->request('https://api.example.com/')->withBearerToken('token')->get();
$client->request('https://api.example.com/')->withDigestAuth('user', 'secret')->get();
$client->request('https://intranet.example.com/')->withNtlmAuth('DOMAIN\\user', 'secret')->get();

$soap = Client::create(null, new WsseAuthMiddleware('user', 'secret'));
```

## Lifecycle

```mermaid
flowchart TD
    A[authentication scheme] --> B{type}
    B -->|Basic/Digest/NTLM| C[CURLOPT_HTTPAUTH + USERPWD]
    B -->|Bearer| D[Authorization header]
    B -->|WSSE| E[X-WSSE: nonce + created + SHA-1 digest]
    C --> F[exchange]
    D --> F
    E --> F
    F --> G{redirect to another host?}
    G -->|yes| H[credentials dropped]
    G -->|no| I[kept]
```

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Basic authentication | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | tie: 6 |
| Bearer token | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | tie: 3 |
| Digest authentication | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ❌ | ✅ | tie: 4 |
| NTLM authentication | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 3 |
| WSSE authentication | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| **Total** | **5/5** | 3/5 | 3/5 | 4/5 | 0/5 | 2/5 | 1/5 | 3/5 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Auth.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Auth.md) · [🇫🇷 Français](../fr/Feature-Auth.md) · [🇪🇸 Español](../es/Feature-Auth.md) · [🇮🇹 Italiano](../it/Feature-Auth.md)
