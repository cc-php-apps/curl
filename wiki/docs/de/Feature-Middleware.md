[🇷🇺 Русский](../ru/Feature-Middleware.md) · [🇬🇧 English](../en/Feature-Middleware.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Middleware.md) · [🇪🇸 Español](../es/Feature-Middleware.md) · [🇮🇹 Italiano](../it/Feature-Middleware.md)

# Middleware, Hooks und Verlauf

## Wozu

Querschnittsaufgaben — Header, Metriken, Audit, Transformationen — sollten sich nicht über alle Aufrufstellen verteilen. Die Middleware-Pipeline umschließt jeden Austausch: `HookMiddleware` bietet Callbacks vor dem Senden, nach Erfolg, bei Fehlern und immer; `HistoryMiddleware` führt einen begrenzten Verlauf von Anfragen und Antworten mit Laufzeiten; `HttpErrorMiddleware` wandelt 4xx/5xx in `HttpStatusException` um.

## Verwendung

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

## Lebenszyklus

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

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Middleware / client decorators | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 4 |
| Before/after request hooks | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | ❌ | Gleichstand: 4 |
| PSR-3 logging | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 4 |
| Request history | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 4 |
| **Gesamt** | **4/4** | **4/4** | 3/4 | 3/4 | 0/4 | 1/4 | 1/4 | 0/4 | Gleichstand: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Middleware.md) · [🇬🇧 English](../en/Feature-Middleware.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Middleware.md) · [🇪🇸 Español](../es/Feature-Middleware.md) · [🇮🇹 Italiano](../it/Feature-Middleware.md)
