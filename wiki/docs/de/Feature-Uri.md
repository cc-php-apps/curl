[🇷🇺 Русский](../ru/Feature-Uri.md) · [🇬🇧 English](../en/Feature-Uri.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Uri.md) · [🇪🇸 Español](../es/Feature-Uri.md) · [🇮🇹 Italiano](../it/Feature-Uri.md)

# Basis-URI, RFC-6570-Vorlagen und IDN

## Wozu

Ein API-Client spricht meist mit einem Host über verschiedene Pfade und Parameter. `withBaseUri()` setzt die Basis, relative Referenzen werden nach RFC 3986 aufgelöst; RFC-6570-Vorlagen (`/users/{id}{?fields*}`) kodieren Variablen sicher ohne manuelles Zusammensetzen von Zeichenketten. Internationalisierte Domains (IDN) werden automatisch in Punycode umgewandelt.

## Verwendung

```php
use CloudCastle\Curl\Client;

$api = Client::create()->withBaseUri('https://api.example.com/v2/');

// GET https://api.example.com/v2/users/42?fields=id,name
$api->request('users/{id}{?fields}', ['id' => 42, 'fields' => ['id', 'name']])->get();

// Host is converted to punycode: https://xn--80ak6aa92e.xn--p1ai/
$api->request('https://пример.рф/')->get();
```

## Lebenszyklus

```mermaid
flowchart LR
    A[template + variables] --> B[UriTemplate::expand RFC 6570]
    B --> C{relative?}
    C -->|yes| D[resolve against base URI RFC 3986]
    C -->|no| E[absolute URL]
    D --> F[Uri::parse: host → punycode]
    E --> F
    F --> G[PendingRequest]
```

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | Gleichstand: 4 |
| URI templates (RFC 6570) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| IDN domains (punycode) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | Gleichstand: 4 |
| **Gesamt** | **3/3** | 2/3 | **3/3** | 0/3 | 0/3 | 0/3 | 2/3 | 0/3 | Gleichstand: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Uri.md) · [🇬🇧 English](../en/Feature-Uri.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Uri.md) · [🇪🇸 Español](../es/Feature-Uri.md) · [🇮🇹 Italiano](../it/Feature-Uri.md)
