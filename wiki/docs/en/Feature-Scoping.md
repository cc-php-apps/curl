[🇷🇺 Русский](../ru/Feature-Scoping.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Scoping.md) · [🇫🇷 Français](../fr/Feature-Scoping.md) · [🇪🇸 Español](../es/Feature-Scoping.md) · [🇮🇹 Italiano](../it/Feature-Scoping.md)

# Per-URL option scoping

## Why

A single client often serves several APIs with different tokens, timeouts and headers. `ScopingMiddleware` applies a request transformation only to URLs matching a regular expression — one service's secret never leaks to another.

## How to use

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\ScopingMiddleware;

$client = Client::create(null, new ScopingMiddleware([
    '~^https://api\.github\.com/~' => static fn ($request) => $request->withHeaders(
        $request->headers()->with('Authorization', 'Bearer ' . $githubToken),
    ),
    '~^https://slow\.example\.com/~' => static fn ($request) => $request->withOptions(
        $request->options()->with(timeout: 120.0),
    ),
]));
```

## Lifecycle

```mermaid
flowchart LR
    A[Request] --> B{URL matches pattern?}
    B -->|yes| C[apply scope transformation]
    B -->|no| D[unchanged]
    C --> E[next middleware]
    D --> E
```

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Per-URL option scoping | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | tie: 4 |
| **Total** | **2/2** | 1/2 | **2/2** | 0/2 | 0/2 | 0/2 | 1/2 | 0/2 | tie: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Scoping.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Scoping.md) · [🇫🇷 Français](../fr/Feature-Scoping.md) · [🇪🇸 Español](../es/Feature-Scoping.md) · [🇮🇹 Italiano](../it/Feature-Scoping.md)
