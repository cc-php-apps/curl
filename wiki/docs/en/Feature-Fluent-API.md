[🇷🇺 Русский](../ru/Feature-Fluent-API.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Fluent-API.md) · [🇫🇷 Français](../fr/Feature-Fluent-API.md) · [🇪🇸 Español](../es/Feature-Fluent-API.md) · [🇮🇹 Italiano](../it/Feature-Fluent-API.md)

# Fluent request API

`PendingRequest` is an immutable builder: every `with*` call
returns a new instance without changing the original. This makes a request template
safe to reuse and thread-safe by value.

```php
use CloudCastle\Curl\Curl;

$base = Curl::request('https://api.example.com')
    ->withBearerToken('token')
    ->withHeader('Accept', 'application/json')
    ->withTimeout(10.0);

// Branching without affecting $base.
$users  = $base->withQuery(['page' => 1])->get();
$create = $base->withJson(['name' => 'Ada'])->post();
```

The terminal methods are `get`, `post`, `put`, `patch`, `delete`, `head`,
`options`, `send` (perform the exchange) and `build` (returns an immutable
`Request` for a pool). Separately, `toCurlCommand()` prints the equivalent
`curl` command (with secret redaction by default).

## Lifecycle

```mermaid
flowchart LR
    A[Curl::request URL] --> B[PendingRequest]
    B -->|withHeader/withJson/…| B
    B -->|build| C[Request: immutable]
    B -->|get/post/…/send| D[Client.send]
    B -->|toCurlCommand| E[curl string]
    C --> F[Pool]
    D --> G[Response]
```

## Why immutability

- A shared template (`$base`) cannot be accidentally corrupted in one code branch.
- Each `with*` documents exactly one change.
- The value is easy to cache and reuse across requests.

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Fluent request builder | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | tie: 4 |
| URI templates (RFC 6570) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| IDN domains (punycode) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | tie: 4 |
| Exceptions on 4xx/5xx | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | tie: 4 |
| Raw cURL options | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | tie: 7 |
| Delay before sending | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| **Total** | **7/7** | 5/7 | 5/7 | 1/7 | 1/7 | 1/7 | 4/7 | 1/7 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Fluent-API.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Fluent-API.md) · [🇫🇷 Français](../fr/Feature-Fluent-API.md) · [🇪🇸 Español](../es/Feature-Fluent-API.md) · [🇮🇹 Italiano](../it/Feature-Fluent-API.md)
