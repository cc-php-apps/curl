[🇷🇺 Русский](../ru/Feature-Rate-limit.md) · [🇬🇧 English](../en/Feature-Rate-limit.md) · [🇩🇪 Deutsch](../de/Feature-Rate-limit.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Rate-limit.md) · [🇮🇹 Italiano](../it/Feature-Rate-limit.md)

# Limitation du débit de requêtes

## Pourquoi

Les API externes bannissent les clients qui dépassent leurs quotas. `RateLimitMiddleware` maintient au plus `limit` requêtes par fenêtre glissante de `interval` secondes — globalement ou par hôte — en attendant exactement le temps nécessaire au lieu de subir des `429` et des nouvelles tentatives.

## Utilisation

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\RateLimitMiddleware;

// No more than 10 requests per second to each host.
$client = Client::create(null, new RateLimitMiddleware(limit: 10, interval: 1.0, perHost: true));

foreach ($ids as $id) {
    $client->request('https://api.example.com/items/{id}', ['id' => $id])->get();
}
```

## Cycle de vie

```mermaid
flowchart LR
    A[Request] --> B[drop timestamps older than window]
    B --> C{timestamps < limit?}
    C -->|yes| D[record timestamp and send]
    C -->|no| E[sleep until window frees]
    E --> B
```

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Request rate limiting | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | égalité : 3 |
| Retry-After support | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| **Total** | **2/2** | 0/2 | **2/2** | 0/2 | 0/2 | 1/2 | 0/2 | 0/2 | égalité : 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Rate-limit.md) · [🇬🇧 English](../en/Feature-Rate-limit.md) · [🇩🇪 Deutsch](../de/Feature-Rate-limit.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Rate-limit.md) · [🇮🇹 Italiano](../it/Feature-Rate-limit.md)
