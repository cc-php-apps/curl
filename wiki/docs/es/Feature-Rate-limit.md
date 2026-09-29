[🇷🇺 Русский](../ru/Feature-Rate-limit.md) · [🇬🇧 English](../en/Feature-Rate-limit.md) · [🇩🇪 Deutsch](../de/Feature-Rate-limit.md) · [🇫🇷 Français](../fr/Feature-Rate-limit.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Rate-limit.md)

# Limitación de la tasa de peticiones

## Por qué

Las API externas bloquean a los clientes que superan sus cuotas. `RateLimitMiddleware` mantiene como máximo `limit` peticiones por ventana deslizante de `interval` segundos — globalmente o por host — esperando exactamente lo necesario en lugar de recibir `429` y reintentar.

## Cómo usarlo

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\RateLimitMiddleware;

// No more than 10 requests per second to each host.
$client = Client::create(null, new RateLimitMiddleware(limit: 10, interval: 1.0, perHost: true));

foreach ($ids as $id) {
    $client->request('https://api.example.com/items/{id}', ['id' => $id])->get();
}
```

## Ciclo de vida

```mermaid
flowchart LR
    A[Request] --> B[drop timestamps older than window]
    B --> C{timestamps < limit?}
    C -->|yes| D[record timestamp and send]
    C -->|no| E[sleep until window frees]
    E --> B
```

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Request rate limiting | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | empate: 3 |
| Retry-After support | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| **Total** | **2/2** | 0/2 | **2/2** | 0/2 | 0/2 | 1/2 | 0/2 | 0/2 | empate: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Rate-limit.md) · [🇬🇧 English](../en/Feature-Rate-limit.md) · [🇩🇪 Deutsch](../de/Feature-Rate-limit.md) · [🇫🇷 Français](../fr/Feature-Rate-limit.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Rate-limit.md)
