[🇷🇺 Русский](../ru/Feature-Cache.md) · [🇬🇧 English](../en/Feature-Cache.md) · [🇩🇪 Deutsch](../de/Feature-Cache.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Cache.md) · [🇮🇹 Italiano](../it/Feature-Cache.md)

# Cache HTTP (RFC 9111)

## Pourquoi

Les requêtes répétées vers des ressources inchangées gaspillent le réseau et les quotas d'API. `CacheMiddleware` met en cache les réponses GET/HEAD dans n'importe quel stockage PSR-16 selon la RFC 9111 : il respecte `Cache-Control` (`max-age`, `no-store`, `private`) et `Expires`, et revalide les entrées périmées par requêtes conditionnelles `ETag`/`Last-Modified` — un `304` rafraîchit l'entrée sans retransférer le corps.

## Utilisation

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

## Cycle de vie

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

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP cache (RFC 9111) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| **Total** | **1/1** | 0/1 | **1/1** | 0/1 | 0/1 | 0/1 | 0/1 | 0/1 | égalité : 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Cache.md) · [🇬🇧 English](../en/Feature-Cache.md) · [🇩🇪 Deutsch](../de/Feature-Cache.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Cache.md) · [🇮🇹 Italiano](../it/Feature-Cache.md)
