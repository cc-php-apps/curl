[🇷🇺 Русский](../ru/Feature-Uri.md) · [🇬🇧 English](../en/Feature-Uri.md) · [🇩🇪 Deutsch](../de/Feature-Uri.md) · [🇫🇷 Français](../fr/Feature-Uri.md) · [🇪🇸 Español](../es/Feature-Uri.md) · **🇮🇹 Italiano**

# URI di base, template RFC 6570 e IDN

## Perché

Un client API di solito parla con un solo host con percorsi e parametri diversi. `withBaseUri()` imposta la base e i riferimenti relativi vengono risolti secondo la RFC 3986; i template RFC 6570 (`/users/{id}{?fields*}`) codificano le variabili in modo sicuro, senza concatenare stringhe a mano. I domini internazionalizzati (IDN) vengono convertiti automaticamente in punycode.

## Come usarlo

```php
use CloudCastle\Curl\Client;

$api = Client::create()->withBaseUri('https://api.example.com/v2/');

// GET https://api.example.com/v2/users/42?fields=id,name
$api->request('users/{id}{?fields}', ['id' => 42, 'fields' => ['id', 'name']])->get();

// Host is converted to punycode: https://xn--80ak6aa92e.xn--p1ai/
$api->request('https://пример.рф/')->get();
```

## Ciclo di vita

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

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | pari: 4 |
| URI templates (RFC 6570) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| IDN domains (punycode) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | pari: 4 |
| **Totale** | **3/3** | 2/3 | **3/3** | 0/3 | 0/3 | 0/3 | 2/3 | 0/3 | pari: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Uri.md) · [🇬🇧 English](../en/Feature-Uri.md) · [🇩🇪 Deutsch](../de/Feature-Uri.md) · [🇫🇷 Français](../fr/Feature-Uri.md) · [🇪🇸 Español](../es/Feature-Uri.md) · **🇮🇹 Italiano**
