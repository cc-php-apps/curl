[🇷🇺 Русский](../ru/Feature-Cache.md) · [🇬🇧 English](../en/Feature-Cache.md) · [🇩🇪 Deutsch](../de/Feature-Cache.md) · [🇫🇷 Français](../fr/Feature-Cache.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Cache.md)

# Caché HTTP (RFC 9111)

## Por qué

Las peticiones repetidas a recursos sin cambios malgastan red y cuotas de API. `CacheMiddleware` guarda en caché las respuestas GET/HEAD en cualquier almacén PSR-16 según RFC 9111: respeta `Cache-Control` (`max-age`, `no-store`, `private`) y `Expires`, y revalida las entradas caducadas con peticiones condicionales `ETag`/`Last-Modified` — un `304` actualiza la entrada sin volver a transferir el cuerpo.

## Cómo usarlo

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

## Ciclo de vida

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

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP cache (RFC 9111) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| **Total** | **1/1** | 0/1 | **1/1** | 0/1 | 0/1 | 0/1 | 0/1 | 0/1 | empate: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Cache.md) · [🇬🇧 English](../en/Feature-Cache.md) · [🇩🇪 Deutsch](../de/Feature-Cache.md) · [🇫🇷 Français](../fr/Feature-Cache.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Cache.md)
