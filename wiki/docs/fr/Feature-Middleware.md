[🇷🇺 Русский](../ru/Feature-Middleware.md) · [🇬🇧 English](../en/Feature-Middleware.md) · [🇩🇪 Deutsch](../de/Feature-Middleware.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Middleware.md) · [🇮🇹 Italiano](../it/Feature-Middleware.md)

# Middleware, hooks et historique

## Pourquoi

Les préoccupations transverses — en-têtes, métriques, audit, transformations — ne doivent pas se disperser dans le code appelant. Le pipeline de middleware enveloppe chaque échange : `HookMiddleware` fournit des callbacks avant l'envoi, après succès, en cas d'erreur et dans tous les cas ; `HistoryMiddleware` conserve un historique borné des requêtes et réponses avec leur durée ; `HttpErrorMiddleware` transforme les 4xx/5xx en `HttpStatusException`.

## Utilisation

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

## Cycle de vie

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

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Middleware / client decorators | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | égalité : 4 |
| Before/after request hooks | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | ❌ | égalité : 4 |
| PSR-3 logging | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | égalité : 4 |
| Request history | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | égalité : 4 |
| **Total** | **4/4** | **4/4** | 3/4 | 3/4 | 0/4 | 1/4 | 1/4 | 0/4 | égalité : 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Middleware.md) · [🇬🇧 English](../en/Feature-Middleware.md) · [🇩🇪 Deutsch](../de/Feature-Middleware.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Middleware.md) · [🇮🇹 Italiano](../it/Feature-Middleware.md)
