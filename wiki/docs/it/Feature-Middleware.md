[🇷🇺 Русский](../ru/Feature-Middleware.md) · [🇬🇧 English](../en/Feature-Middleware.md) · [🇩🇪 Deutsch](../de/Feature-Middleware.md) · [🇫🇷 Français](../fr/Feature-Middleware.md) · [🇪🇸 Español](../es/Feature-Middleware.md) · **🇮🇹 Italiano**

# Middleware, hook e cronologia

## Perché

Le funzionalità trasversali — header, metriche, audit, trasformazioni — non devono disperdersi nel codice chiamante. La pipeline di middleware avvolge ogni scambio: `HookMiddleware` offre callback prima dell'invio, dopo il successo, in caso di errore e sempre; `HistoryMiddleware` conserva una cronologia limitata di richieste e risposte con la durata; `HttpErrorMiddleware` trasforma i 4xx/5xx in `HttpStatusException`.

## Come usarlo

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

## Ciclo di vita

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

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Middleware / client decorators | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | pari: 4 |
| Before/after request hooks | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | ❌ | pari: 4 |
| PSR-3 logging | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | pari: 4 |
| Request history | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | pari: 4 |
| **Totale** | **4/4** | **4/4** | 3/4 | 3/4 | 0/4 | 1/4 | 1/4 | 0/4 | pari: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Middleware.md) · [🇬🇧 English](../en/Feature-Middleware.md) · [🇩🇪 Deutsch](../de/Feature-Middleware.md) · [🇫🇷 Français](../fr/Feature-Middleware.md) · [🇪🇸 Español](../es/Feature-Middleware.md) · **🇮🇹 Italiano**
