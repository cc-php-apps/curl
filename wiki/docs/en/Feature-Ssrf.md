[🇷🇺 Русский](../ru/Feature-Ssrf.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Ssrf.md) · [🇫🇷 Français](../fr/Feature-Ssrf.md) · [🇪🇸 Español](../es/Feature-Ssrf.md) · [🇮🇹 Italiano](../it/Feature-Ssrf.md)

# SSRF protection

SSRF (Server-Side Request Forgery) is a class of attacks in which an attacker
makes the server access an internal address (cloud metadata, databases,
admin panels). Protection is enabled **by default**: the address of every request and every
[redirect](Feature-Redirects.md) is checked before going to the network.

Blocked:

- unsafe schemes (only `http`/`https` are allowed);
- private and special-purpose IP ranges (loopback, RFC 1918, link-local,
  `169.254.0.0/16`, IPv6 ULA, etc.).

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\Exception\SsrfException;

try {
    Curl::request('http://169.254.169.254/latest/meta-data/')->get();
} catch (SsrfException $e) {
    // the request is blocked before it is sent
}
```

If access to a private network is really needed (an internal service),
explicitly allow it for the specific request:

```php
Curl::request('http://10.0.0.5/health')
    ->withPrivateNetwork()   // a deliberate exception
    ->get();
```

To disable protection entirely (not recommended) — `withoutSsrfProtection()`.

## Check lifecycle

```mermaid
flowchart TD
    A[request or redirect address] --> B{http/https scheme?}
    B -->|no| X[SsrfException]
    B -->|yes| C[resolve the name to an IP]
    C --> D{IP in a private range?}
    D -->|yes| E{withPrivateNetwork?}
    E -->|no| X
    E -->|yes| F[allow]
    D -->|no| F
    F --> G[perform the exchange]
```

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| DNS pinning (resolve) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 2 |
| **Total** | **2/2** | 0/2 | **2/2** | 0/2 | 0/2 | 0/2 | 0/2 | 1/2 | tie: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Ssrf.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Ssrf.md) · [🇫🇷 Français](../fr/Feature-Ssrf.md) · [🇪🇸 Español](../es/Feature-Ssrf.md) · [🇮🇹 Italiano](../it/Feature-Ssrf.md)
