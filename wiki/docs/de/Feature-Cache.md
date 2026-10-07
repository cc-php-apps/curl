[🇷🇺 Русский](../ru/Feature-Cache.md) · [🇬🇧 English](../en/Feature-Cache.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Cache.md) · [🇪🇸 Español](../es/Feature-Cache.md) · [🇮🇹 Italiano](../it/Feature-Cache.md)

# HTTP-Cache (RFC 9111)

## Wozu

Wiederholte Anfragen nach unveränderten Ressourcen verschwenden Netzwerk und API-Kontingente. `CacheMiddleware` speichert GET/HEAD-Antworten in einem beliebigen PSR-16-Speicher nach RFC 9111: `Cache-Control` (`max-age`, `no-store`, `private`) und `Expires` werden beachtet, veraltete Einträge per bedingter Anfrage mit `ETag`/`Last-Modified` neu validiert — ein `304` frischt den Eintrag auf, ohne den Body erneut zu übertragen.

## Verwendung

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

## Lebenszyklus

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

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP cache (RFC 9111) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| **Gesamt** | **1/1** | 0/1 | **1/1** | 0/1 | 0/1 | 0/1 | 0/1 | 0/1 | Gleichstand: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Cache.md) · [🇬🇧 English](../en/Feature-Cache.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Cache.md) · [🇪🇸 Español](../es/Feature-Cache.md) · [🇮🇹 Italiano](../it/Feature-Cache.md)
