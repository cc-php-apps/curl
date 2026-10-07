[🇷🇺 Русский](../ru/Feature-Share.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Share.md) · [🇫🇷 Français](../fr/Feature-Share.md) · [🇪🇸 Español](../es/Feature-Share.md) · [🇮🇹 Italiano](../it/Feature-Share.md)

# Shared handle (`curl_share`)

`ShareHandle` wraps `curl_share_init` and lets multiple requests
reuse a shared cache: DNS resolution, TLS sessions, cookies and (where supported)
the connection pool. This noticeably speeds up series of requests to the same host — there is no need
to resolve the name again or re-establish TLS.

The default client (`Client::create()`) already shares DNS, TLS sessions and
connections — including between batches of the concurrent pool: a repeated batch to
the same hosts does not reopen connections. Your own `ShareHandle` is needed to
change the set of shared data or to share it between different clients.

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\ShareHandle;

$share = new ShareHandle(
    shareDns: true,
    shareSsl: true,
    shareCookies: false,
    shareConnections: true,
);

foreach ($paths as $path) {
    Curl::request('https://api.example.com' . $path)
        ->withShare($share)
        ->get();
}

$share->close();  // release the resource when the series is finished
```

## Lifecycle

```mermaid
flowchart TD
    A[new ShareHandle: choose what to share] --> B[withShare on every request]
    B --> C[request 1: DNS resolution + TLS handshake]
    C --> D[DNS/TLS cache stored in share]
    D --> E[requests 2..N: reuse the cache]
    E --> F[close: release curl_share]
```

## When to use

- Many requests to one or several persistent hosts.
- A shared cookie context between requests is needed (`shareCookies: true`).
- Minimizing latency on repeated TLS handshakes matters.

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| curl_share: shared DNS/TLS/connections | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 2 |
| DNS pinning (resolve) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 2 |
| IPv4/IPv6 selection | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 2 |
| Network interface binding | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 2 |
| **Total** | **4/4** | 1/4 | 3/4 | 0/4 | 0/4 | 0/4 | 0/4 | 4/4 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Share.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Share.md) · [🇫🇷 Français](../fr/Feature-Share.md) · [🇪🇸 Español](../es/Feature-Share.md) · [🇮🇹 Italiano](../it/Feature-Share.md)
