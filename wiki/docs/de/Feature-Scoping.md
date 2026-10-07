[🇷🇺 Русский](../ru/Feature-Scoping.md) · [🇬🇧 English](../en/Feature-Scoping.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Scoping.md) · [🇪🇸 Español](../es/Feature-Scoping.md) · [🇮🇹 Italiano](../it/Feature-Scoping.md)

# Optionen je URL-Muster

## Wozu

Ein Client bedient oft mehrere APIs mit unterschiedlichen Tokens, Timeouts und Headern. `ScopingMiddleware` wendet eine Anfrage-Transformation nur auf Adressen an, die einem regulären Ausdruck entsprechen — das Geheimnis eines Dienstes gelangt nie zu einem anderen.

## Verwendung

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

## Lebenszyklus

```mermaid
flowchart LR
    A[Request] --> B{URL matches pattern?}
    B -->|yes| C[apply scope transformation]
    B -->|no| D[unchanged]
    C --> E[next middleware]
    D --> E
```

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Per-URL option scoping | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | Gleichstand: 4 |
| **Gesamt** | **2/2** | 1/2 | **2/2** | 0/2 | 0/2 | 0/2 | 1/2 | 0/2 | Gleichstand: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Scoping.md) · [🇬🇧 English](../en/Feature-Scoping.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Scoping.md) · [🇪🇸 Español](../es/Feature-Scoping.md) · [🇮🇹 Italiano](../it/Feature-Scoping.md)
