[🇷🇺 Русский](../ru/Feature-Rate-limit.md) · [🇬🇧 English](../en/Feature-Rate-limit.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Rate-limit.md) · [🇪🇸 Español](../es/Feature-Rate-limit.md) · [🇮🇹 Italiano](../it/Feature-Rate-limit.md)

# Begrenzung der Anfragerate

## Wozu

Externe APIs sperren Clients, die ihre Kontingente überschreiten. `RateLimitMiddleware` hält höchstens `limit` Anfragen pro gleitendem Fenster von `interval` Sekunden ein — global oder pro Host — und wartet genau so lange wie nötig, statt `429`-Antworten und Wiederholungen zu provozieren.

## Verwendung

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\RateLimitMiddleware;

// No more than 10 requests per second to each host.
$client = Client::create(null, new RateLimitMiddleware(limit: 10, interval: 1.0, perHost: true));

foreach ($ids as $id) {
    $client->request('https://api.example.com/items/{id}', ['id' => $id])->get();
}
```

## Lebenszyklus

```mermaid
flowchart LR
    A[Request] --> B[drop timestamps older than window]
    B --> C{timestamps < limit?}
    C -->|yes| D[record timestamp and send]
    C -->|no| E[sleep until window frees]
    E --> B
```

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Request rate limiting | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | Gleichstand: 3 |
| Retry-After support | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| **Gesamt** | **2/2** | 0/2 | **2/2** | 0/2 | 0/2 | 1/2 | 0/2 | 0/2 | Gleichstand: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Rate-limit.md) · [🇬🇧 English](../en/Feature-Rate-limit.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Rate-limit.md) · [🇪🇸 Español](../es/Feature-Rate-limit.md) · [🇮🇹 Italiano](../it/Feature-Rate-limit.md)
