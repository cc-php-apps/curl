[🇷🇺 Русский](../ru/Feature-Redirects.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Redirects.md) · [🇫🇷 Français](../fr/Feature-Redirects.md) · [🇪🇸 Español](../es/Feature-Redirects.md) · [🇮🇹 Italiano](../it/Feature-Redirects.md)

# Redirects

Redirects are handled manually — one hop at a time — instead of
`CURLOPT_FOLLOWLOCATION`. This gives control and security: **before every**
hop the [SSRF check](Feature-Ssrf.md) is performed again, and on a host change
sensitive headers (`Authorization`, cookies) are stripped so that credentials
do not leak to a foreign domain.

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://example.com/legacy')
    ->withRedirects(5)   // at most 5 hops
    ->get();

echo $response->effectiveUrl();   // final address after the redirects
```

To disable redirects entirely — `withoutRedirects()`.

## Lifecycle

```mermaid
flowchart TD
    A[request] --> B[perform the exchange]
    B --> C{3xx response with Location?}
    C -->|no| D[return Response]
    C -->|yes| E{hop limit not exhausted?}
    E -->|no| D
    E -->|yes| F[build the redirect address]
    F --> G[SSRF re-check]
    G --> H{host change?}
    H -->|yes| I[strip Authorization and cookies]
    H -->|no| J[keep the headers]
    I --> B
    J --> B
```

## Why not CURLOPT_FOLLOWLOCATION

cURL's built-in following does not re-check the target for SSRF and may send
authorization headers to the new host. Manual hops close both risks.

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Redirects | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | tie: 6 |
| Redirect history | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | tie: 3 |
| **Total** | **2/2** | **2/2** | 1/2 | 1/2 | 0/2 | 1/2 | **2/2** | 1/2 | tie: 3 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Redirects.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Redirects.md) · [🇫🇷 Français](../fr/Feature-Redirects.md) · [🇪🇸 Español](../es/Feature-Redirects.md) · [🇮🇹 Italiano](../it/Feature-Redirects.md)
