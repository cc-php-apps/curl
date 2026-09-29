[🇷🇺 Русский](../ru/Feature-Retries.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Retries.md) · [🇫🇷 Français](../fr/Feature-Retries.md) · [🇪🇸 Español](../es/Feature-Retries.md) · [🇮🇹 Italiano](../it/Feature-Retries.md)

# Retries with exponential backoff

A retry is performed on a network error and on responses the server considers
temporary (by default `429`, `500`, `502`, `503`, `504`). The delay grows exponentially with
jitter, and when a `Retry-After` header is present, the wait time specified by the server
is respected.

```php
use CloudCastle\Curl\Curl;

Curl::request('https://api.example.com/orders')
    ->withRetries(3)   // up to 3 retries
    ->post();
```

Delays are fine-tuned via `Backoff`, and the policy (which responses to
retry) via `RetryPolicy`:

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\Retry\Backoff;

Curl::request($url)
    ->withRetries(5, new Backoff(baseDelay: 0.2, multiplier: 2.0, maxDelay: 10.0))
    ->get();
```

## Lifecycle

```mermaid
flowchart TD
    A[request] --> B[perform the exchange]
    B --> C{success or non-retryable response?}
    C -->|yes| D[return Response]
    C -->|no| E{attempts left?}
    E -->|no| F[return the last response / throw an exception]
    E -->|yes| G{Retry-After present?}
    G -->|yes| H[wait for the time specified by the server]
    G -->|no| I[wait base × multiplier^attempt + jitter]
    H --> B
    I --> B
```

## Retry-After

Both header formats are supported: a number of seconds and an HTTP date. The delay
specified by the server takes priority over the computed one — this reduces the risk of aggravating
the service overload.

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Request retries | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | tie: 4 |
| Exponential backoff with jitter | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| Retry-After support | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| **Total** | **3/3** | 1/3 | **3/3** | 0/3 | 0/3 | 1/3 | 0/3 | 0/3 | tie: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Retries.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Retries.md) · [🇫🇷 Français](../fr/Feature-Retries.md) · [🇪🇸 Español](../es/Feature-Retries.md) · [🇮🇹 Italiano](../it/Feature-Retries.md)
