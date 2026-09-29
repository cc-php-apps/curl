[🇷🇺 Русский](../ru/Feature-Scoping.md) · [🇬🇧 English](../en/Feature-Scoping.md) · [🇩🇪 Deutsch](../de/Feature-Scoping.md) · [🇫🇷 Français](../fr/Feature-Scoping.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Scoping.md)

# Opciones por patrón de URL

## Por qué

Un mismo cliente suele atender varias API con tokens, tiempos de espera y cabeceras diferentes. `ScopingMiddleware` aplica una transformación solo a las URL que coinciden con una expresión regular: el secreto de un servicio nunca llega a otro.

## Cómo usarlo

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\ScopingMiddleware;

$client = Client::create(null, new ScopingMiddleware([
    '~^https://api\.github\.com/~' => static fn ($request) => $request->withHeaders(
        $request->headers()->with('Authorization', 'Bearer ' . $githubToken),
    ),
    '~^https://slow\.example\.com/~' => static fn ($request) => $request->withOptions(
        $request->options()->with(timeout: 120.0),
    ),
]));
```

## Ciclo de vida

```mermaid
flowchart LR
    A[Request] --> B{URL matches pattern?}
    B -->|yes| C[apply scope transformation]
    B -->|no| D[unchanged]
    C --> E[next middleware]
    D --> E
```

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Per-URL option scoping | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | empate: 4 |
| **Total** | **2/2** | 1/2 | **2/2** | 0/2 | 0/2 | 0/2 | 1/2 | 0/2 | empate: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Scoping.md) · [🇬🇧 English](../en/Feature-Scoping.md) · [🇩🇪 Deutsch](../de/Feature-Scoping.md) · [🇫🇷 Français](../fr/Feature-Scoping.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Scoping.md)
