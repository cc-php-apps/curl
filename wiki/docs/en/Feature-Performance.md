[🇷🇺 Русский](../ru/Feature-Performance.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Performance.md) · [🇫🇷 Français](../fr/Feature-Performance.md) · [🇪🇸 Español](../es/Feature-Performance.md) · [🇮🇹 Italiano](../it/Feature-Performance.md)

# Performance

The default client is tuned for high performance out of the box and does not
sacrifice security: TLS verification, SSRF protection and secret masking remain
active. The fast paths are enabled by default — no separate configuration is
required.

## Connection reuse (keep-alive)

The handler keeps a single cURL handle and reuses it across exchanges: between
requests `curl_reset` is called (the options are cleared), but the pool of
TCP/TLS connections is preserved. As a result, repeated requests to the same host
**do not perform a new TCP connection and TLS handshake** — the most
time-consuming part of an HTTP request. In addition, `CURLOPT_TCP_KEEPALIVE` is
enabled so that the connection is not dropped by a NAT/firewall timeout.

Security does not suffer: the TLS options (certificate verification, pinning,
etc.) are set again on every exchange, and keep-alive does not reuse a connection
across different TLS parameters.

```php
use CloudCastle\Curl\Curl;

// Repeated requests to the same host reuse the connection automatically.
$a = Curl::request('https://api.example.com/1')->get();
$b = Curl::request('https://api.example.com/2')->get(); // without a new handshake
```

## Shared DNS and TLS cache

By default the standard client uses a shared
[`ShareHandle`](Feature-Share.md) pool with a cache of DNS and TLS sessions. This
speeds up both the parallel [pool](Feature-Pool.md) and the cases where the handle
is recreated after all: name resolution and TLS sessions are reused across
requests.

## Single DNS resolution in SSRF protection

SSRF protection resolves the host name in order to check its IP for membership in
internal ranges. Previously the same name was resolved again by cURL when
connecting — a double DNS resolution on every request. Now the verified IP address
is pinned to the connection (`CURLOPT_RESOLVE`), so cURL **does not resolve the
name a second time** and connects exactly to the verified address.

This is not only faster but also **safer**: it closes the DNS-spoofing window
between the check and the connection (DNS-rebinding) — cURL cannot go to an
address other than the verified one. See also [SSRF protection](Feature-Ssrf.md).

## Low CPU overhead

- The middleware pipeline is built once per client, not per request.
- The body sink mode (memory / file / chunk handler) in the response accumulator
  is computed in advance — no type checks are spent on each body chunk.
- The body is not buffered in full during streaming [download](Feature-Streaming.md).

## Parallelism

For bulk requests use the [pool](Feature-Pool.md) built on `curl_multi` with a
concurrency window — it runs requests in parallel and shares the DNS/TLS cache.

## Exchange lifecycle

```mermaid
flowchart TD
    A[Request] --> B{handle exists?}
    B -->|no| C[curl_init: create]
    B -->|yes| D[curl_reset: clear options, keep connections]
    C --> E[set options and security options]
    D --> E
    E --> F{host already in the connection pool?}
    F -->|yes| G[reuse TCP/TLS]
    F -->|no| H[new connection and handshake]
    G --> I[exchange]
    H --> I
```

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP/2 | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | tie: 6 |
| HTTP/3 | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | **CloudCastle** |
| curl_share: shared DNS/TLS/connections | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 2 |
| Timings (DNS/TLS/TTFB) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | tie: 4 |
| Concurrency window | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | tie: 4 |
| Transfer speed limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | **CloudCastle** |
| Idle (read) timeout | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 3 |
| **Total** | **7/7** | 4/7 | 5/7 | 1/7 | 1/7 | 3/7 | 0/7 | 5/7 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Performance.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Performance.md) · [🇫🇷 Français](../fr/Feature-Performance.md) · [🇪🇸 Español](../es/Feature-Performance.md) · [🇮🇹 Italiano](../it/Feature-Performance.md)
