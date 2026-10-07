[🇷🇺 Русский](../ru/Feature-Cache.md) · [🇬🇧 English](../en/Feature-Cache.md) · [🇩🇪 Deutsch](../de/Feature-Cache.md) · [🇫🇷 Français](../fr/Feature-Cache.md) · [🇪🇸 Español](../es/Feature-Cache.md) · **🇮🇹 Italiano**

# Cache HTTP (RFC 9111)

## Perché

Le richieste ripetute a risorse invariate sprecano rete e quote API. `CacheMiddleware` memorizza le risposte GET/HEAD in qualsiasi archivio PSR-16 secondo la RFC 9111: rispetta `Cache-Control` (`max-age`, `no-store`, `private`) ed `Expires` e rivalida le voci scadute con richieste condizionali `ETag`/`Last-Modified` — un `304` aggiorna la voce senza ritrasferire il corpo.

## Come usarlo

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

## Ciclo di vita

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

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP cache (RFC 9111) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| **Totale** | **1/1** | 0/1 | **1/1** | 0/1 | 0/1 | 0/1 | 0/1 | 0/1 | pari: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Cache.md) · [🇬🇧 English](../en/Feature-Cache.md) · [🇩🇪 Deutsch](../de/Feature-Cache.md) · [🇫🇷 Français](../fr/Feature-Cache.md) · [🇪🇸 Español](../es/Feature-Cache.md) · **🇮🇹 Italiano**
