[🇷🇺 Русский](../ru/Feature-Middleware.md) · [🇬🇧 English](../en/Feature-Middleware.md) · [🇩🇪 Deutsch](../de/Feature-Middleware.md) · [🇫🇷 Français](../fr/Feature-Middleware.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Middleware.md)

# Middleware, hooks e historial

## Por qué

Las tareas transversales — cabeceras, métricas, auditoría, transformaciones — no deben dispersarse por el código de llamada. El pipeline de middleware envuelve cada intercambio: `HookMiddleware` ofrece callbacks antes del envío, tras el éxito, ante un error y siempre; `HistoryMiddleware` guarda un historial acotado de peticiones y respuestas con su duración; `HttpErrorMiddleware` convierte 4xx/5xx en `HttpStatusException`.

## Cómo usarlo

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

## Ciclo de vida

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

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Middleware / client decorators | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | empate: 4 |
| Before/after request hooks | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | ❌ | empate: 4 |
| PSR-3 logging | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | empate: 4 |
| Request history | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | empate: 4 |
| **Total** | **4/4** | **4/4** | 3/4 | 3/4 | 0/4 | 1/4 | 1/4 | 0/4 | empate: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Middleware.md) · [🇬🇧 English](../en/Feature-Middleware.md) · [🇩🇪 Deutsch](../de/Feature-Middleware.md) · [🇫🇷 Français](../fr/Feature-Middleware.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Middleware.md)
