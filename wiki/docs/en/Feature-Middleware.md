[🇷🇺 Русский](../ru/Feature-Middleware.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Middleware.md) · [🇫🇷 Français](../fr/Feature-Middleware.md) · [🇪🇸 Español](../es/Feature-Middleware.md) · [🇮🇹 Italiano](../it/Feature-Middleware.md)

# Middleware, hooks and history

## Why

Cross-cutting concerns — headers, metrics, auditing, transformations — should not spread across call sites. The middleware pipeline wraps every exchange: `HookMiddleware` provides callbacks before sending, after success, on error and always; `HistoryMiddleware` keeps a bounded history of requests and responses with durations; `HttpErrorMiddleware` turns 4xx/5xx into `HttpStatusException`.

## How to use

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\HistoryMiddleware;
use CloudCastle\Curl\Middleware\HookMiddleware;
use CloudCastle\Curl\Middleware\HttpErrorMiddleware;

$history = new HistoryMiddleware(limit: 50);

$client = Client::create(
    null,
    new HookMiddleware(
        before: static fn ($request) => $request->withHeaders($request->headers()->with('X-Trace', bin2hex(random_bytes(8)))),
        complete: static fn ($request, $response, $error) => $metrics->increment('http.requests'),
    ),
    $history,
    new HttpErrorMiddleware(),
);

$client->request('https://api.example.com/')->get();
$last = $history->last(); // ['request' => …, 'response' => …, 'error' => null, 'started' => …, 'duration' => …]
```

## Lifecycle

```mermaid
sequenceDiagram
    participant App as Application
    participant Hook as HookMiddleware
    participant Hist as HistoryMiddleware
    participant Err as HttpErrorMiddleware
    participant H as Handler
    App->>Hook: Request
    Hook->>Hook: before()
    Hook->>Hist: Request
    Hist->>Err: Request
    Err->>H: Request
    H-->>Err: Response
    Err-->>Hist: Response or HttpStatusException
    Hist-->>Hook: history entry
    Hook-->>App: success()/error() + complete()
```

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Middleware / client decorators | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | tie: 4 |
| Before/after request hooks | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | ❌ | tie: 4 |
| PSR-3 logging | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | tie: 4 |
| Request history | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | tie: 4 |
| **Total** | **4/4** | **4/4** | 3/4 | 3/4 | 0/4 | 1/4 | 1/4 | 0/4 | tie: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Middleware.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Middleware.md) · [🇫🇷 Français](../fr/Feature-Middleware.md) · [🇪🇸 Español](../es/Feature-Middleware.md) · [🇮🇹 Italiano](../it/Feature-Middleware.md)
