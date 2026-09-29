[🇷🇺 Русский](../ru/Feature-Scoping.md) · [🇬🇧 English](../en/Feature-Scoping.md) · [🇩🇪 Deutsch](../de/Feature-Scoping.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Scoping.md) · [🇮🇹 Italiano](../it/Feature-Scoping.md)

# Options par motif d'URL

## Pourquoi

Un même client sert souvent plusieurs API avec des jetons, délais et en-têtes différents. `ScopingMiddleware` n'applique une transformation qu'aux URL correspondant à une expression régulière — le secret d'un service ne fuit jamais vers un autre.

## Utilisation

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

## Cycle de vie

```mermaid
flowchart LR
    A[Request] --> B{URL matches pattern?}
    B -->|yes| C[apply scope transformation]
    B -->|no| D[unchanged]
    C --> E[next middleware]
    D --> E
```

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Per-URL option scoping | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | égalité : 4 |
| **Total** | **2/2** | 1/2 | **2/2** | 0/2 | 0/2 | 0/2 | 1/2 | 0/2 | égalité : 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Scoping.md) · [🇬🇧 English](../en/Feature-Scoping.md) · [🇩🇪 Deutsch](../de/Feature-Scoping.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Scoping.md) · [🇮🇹 Italiano](../it/Feature-Scoping.md)
