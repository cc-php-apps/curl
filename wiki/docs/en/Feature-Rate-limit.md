[🇷🇺 Русский](../ru/Feature-Rate-limit.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Rate-limit.md) · [🇫🇷 Français](../fr/Feature-Rate-limit.md) · [🇪🇸 Español](../es/Feature-Rate-limit.md) · [🇮🇹 Italiano](../it/Feature-Rate-limit.md)

# Request rate limiting

## Why

External APIs ban clients that exceed their quotas. `RateLimitMiddleware` keeps at most `limit` requests per sliding window of `interval` seconds — globally or per host — waiting exactly as long as needed instead of hitting `429` responses and retries.

## How to use

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\RateLimitMiddleware;

// No more than 10 requests per second to each host.
$client = Client::create(null, new RateLimitMiddleware(limit: 10, interval: 1.0, perHost: true));

foreach ($ids as $id) {
    $client->request('https://api.example.com/items/{id}', ['id' => $id])->get();
}
```

## Lifecycle

```mermaid
flowchart LR
    A[Request] --> B[drop timestamps older than window]
    B --> C{timestamps < limit?}
    C -->|yes| D[record timestamp and send]
    C -->|no| E[sleep until window frees]
    E --> B
```

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Request rate limiting | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | tie: 3 |
| Retry-After support | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| **Total** | **2/2** | 0/2 | **2/2** | 0/2 | 0/2 | 1/2 | 0/2 | 0/2 | tie: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Rate-limit.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Rate-limit.md) · [🇫🇷 Français](../fr/Feature-Rate-limit.md) · [🇪🇸 Español](../es/Feature-Rate-limit.md) · [🇮🇹 Italiano](../it/Feature-Rate-limit.md)
