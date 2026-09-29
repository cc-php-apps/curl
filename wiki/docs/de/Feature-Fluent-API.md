[🇷🇺 Русский](../ru/Feature-Fluent-API.md) · [🇬🇧 English](../en/Feature-Fluent-API.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Fluent-API.md) · [🇪🇸 Español](../es/Feature-Fluent-API.md) · [🇮🇹 Italiano](../it/Feature-Fluent-API.md)

# Fluent Request API

`PendingRequest` ist ein unveränderlicher (immutable) Builder: Jeder Aufruf von
`with*` gibt eine neue Instanz zurück, ohne die ursprüngliche zu verändern.
Dadurch lässt sich eine Anfragevorlage sicher wiederverwenden, und sie ist als
Wert threadsicher.

```php
use CloudCastle\Curl\Curl;

$base = Curl::request('https://api.example.com')
    ->withBearerToken('token')
    ->withHeader('Accept', 'application/json')
    ->withTimeout(10.0);

// Verzweigung ohne Auswirkung auf $base.
$users  = $base->withQuery(['page' => 1])->get();
$create = $base->withJson(['name' => 'Ада'])->post();
```

Terminale Methoden sind `get`, `post`, `put`, `patch`, `delete`, `head`,
`options`, `send` (führen die Übertragung aus) und `build` (gibt einen
unveränderlichen `Request` für den Pool zurück). Zusätzlich gibt
`toCurlCommand()` den entsprechenden `curl`-Befehl aus (standardmäßig mit
Maskierung von Geheimnissen).

## Lebenszyklus

```mermaid
flowchart LR
    A[Curl::request URL] --> B[PendingRequest]
    B -->|withHeader/withJson/…| B
    B -->|build| C[Request: unveränderlich]
    B -->|get/post/…/send| D[Client.send]
    B -->|toCurlCommand| E[curl-String]
    C --> F[Pool]
    D --> G[Response]
```

## Warum Unveränderlichkeit

- Die gemeinsame Vorlage (`$base`) kann nicht versehentlich in einem Codezweig
  beschädigt werden.
- Jedes `with*` dokumentiert genau eine Änderung.
- Der Wert lässt sich leicht cachen und zwischen Anfragen wiederverwenden.

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Fluent request builder | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | Gleichstand: 4 |
| URI templates (RFC 6570) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| IDN domains (punycode) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | Gleichstand: 4 |
| Exceptions on 4xx/5xx | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | Gleichstand: 4 |
| Raw cURL options | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | Gleichstand: 7 |
| Delay before sending | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| **Gesamt** | **7/7** | 5/7 | 5/7 | 1/7 | 1/7 | 1/7 | 4/7 | 1/7 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Fluent-API.md) · [🇬🇧 English](../en/Feature-Fluent-API.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Fluent-API.md) · [🇪🇸 Español](../es/Feature-Fluent-API.md) · [🇮🇹 Italiano](../it/Feature-Fluent-API.md)
