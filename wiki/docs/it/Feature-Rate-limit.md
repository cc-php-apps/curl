[🇷🇺 Русский](../ru/Feature-Rate-limit.md) · [🇬🇧 English](../en/Feature-Rate-limit.md) · [🇩🇪 Deutsch](../de/Feature-Rate-limit.md) · [🇫🇷 Français](../fr/Feature-Rate-limit.md) · [🇪🇸 Español](../es/Feature-Rate-limit.md) · **🇮🇹 Italiano**

# Limitazione della frequenza delle richieste

## Perché

Le API esterne bloccano i client che superano le quote. `RateLimitMiddleware` mantiene al massimo `limit` richieste per finestra scorrevole di `interval` secondi — globalmente o per host — attendendo esattamente il necessario invece di ricevere `429` e ritentare.

## Come usarlo

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\RateLimitMiddleware;

// No more than 10 requests per second to each host.
$client = Client::create(null, new RateLimitMiddleware(limit: 10, interval: 1.0, perHost: true));

foreach ($ids as $id) {
    $client->request('https://api.example.com/items/{id}', ['id' => $id])->get();
}
```

## Ciclo di vita

```mermaid
flowchart LR
    A[Request] --> B[drop timestamps older than window]
    B --> C{timestamps < limit?}
    C -->|yes| D[record timestamp and send]
    C -->|no| E[sleep until window frees]
    E --> B
```

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Request rate limiting | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | pari: 3 |
| Retry-After support | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| **Totale** | **2/2** | 0/2 | **2/2** | 0/2 | 0/2 | 1/2 | 0/2 | 0/2 | pari: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Rate-limit.md) · [🇬🇧 English](../en/Feature-Rate-limit.md) · [🇩🇪 Deutsch](../de/Feature-Rate-limit.md) · [🇫🇷 Français](../fr/Feature-Rate-limit.md) · [🇪🇸 Español](../es/Feature-Rate-limit.md) · **🇮🇹 Italiano**
