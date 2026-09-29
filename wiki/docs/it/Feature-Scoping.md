[🇷🇺 Русский](../ru/Feature-Scoping.md) · [🇬🇧 English](../en/Feature-Scoping.md) · [🇩🇪 Deutsch](../de/Feature-Scoping.md) · [🇫🇷 Français](../fr/Feature-Scoping.md) · [🇪🇸 Español](../es/Feature-Scoping.md) · **🇮🇹 Italiano**

# Opzioni per pattern di URL

## Perché

Un solo client spesso serve più API con token, timeout e header diversi. `ScopingMiddleware` applica una trasformazione solo agli URL che corrispondono a un'espressione regolare: il segreto di un servizio non finisce mai a un altro.

## Come usarlo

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

## Ciclo di vita

```mermaid
flowchart LR
    A[Request] --> B{URL matches pattern?}
    B -->|yes| C[apply scope transformation]
    B -->|no| D[unchanged]
    C --> E[next middleware]
    D --> E
```

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Per-URL option scoping | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | pari: 4 |
| **Totale** | **2/2** | 1/2 | **2/2** | 0/2 | 0/2 | 0/2 | 1/2 | 0/2 | pari: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Scoping.md) · [🇬🇧 English](../en/Feature-Scoping.md) · [🇩🇪 Deutsch](../de/Feature-Scoping.md) · [🇫🇷 Français](../fr/Feature-Scoping.md) · [🇪🇸 Español](../es/Feature-Scoping.md) · **🇮🇹 Italiano**
