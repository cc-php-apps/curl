[🇷🇺 Русский](../ru/Feature-Cache.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Cache.md) · [🇫🇷 Français](../fr/Feature-Cache.md) · [🇪🇸 Español](../es/Feature-Cache.md) · [🇮🇹 Italiano](../it/Feature-Cache.md)

# HTTP cache (RFC 9111)

## Why

Repeated requests for unchanged resources waste network and API quotas. `CacheMiddleware` caches GET/HEAD responses in any PSR-16 store following RFC 9111: it honours `Cache-Control` (`max-age`, `no-store`, `private`) and `Expires`, and revalidates stale entries with `ETag`/`Last-Modified` conditional requests — a `304` refreshes the entry without transferring the body again.

## How to use

```php
use CloudCastle\Cache\SimpleCache;
use CloudCastle\Cache\Store\ArrayStore;
use CloudCastle\Clock\SystemClock;
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\CacheMiddleware;

$cache = new SimpleCache(new ArrayStore(SystemClock::system())); // any PSR-16 implementation
$client = Client::create(null, new CacheMiddleware($cache, defaultTtl: 60));

$client->request('https://api.example.com/catalog')->get(); // network
$client->request('https://api.example.com/catalog')->get(); // from cache
```

## Lifecycle

```mermaid
flowchart TD
    A[GET/HEAD] --> B{entry exists?}
    B -->|no| C[network]
    B -->|fresh| D[response from cache]
    B -->|stale| E[conditional request If-None-Match / If-Modified-Since]
    E -->|304| F[refresh lifetime, return entry]
    E -->|200| G[replace entry]
    C --> H{Cache-Control allows?}
    G --> H
    H -->|yes| I[store in PSR-16]
    H -->|no-store| J[do not store]
```

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP cache (RFC 9111) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| **Total** | **1/1** | 0/1 | **1/1** | 0/1 | 0/1 | 0/1 | 0/1 | 0/1 | tie: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Cache.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Cache.md) · [🇫🇷 Français](../fr/Feature-Cache.md) · [🇪🇸 Español](../es/Feature-Cache.md) · [🇮🇹 Italiano](../it/Feature-Cache.md)
