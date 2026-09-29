[🇷🇺 Русский](../ru/Feature-Uri.md) · [🇬🇧 English](../en/Feature-Uri.md) · [🇩🇪 Deutsch](../de/Feature-Uri.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Uri.md) · [🇮🇹 Italiano](../it/Feature-Uri.md)

# URI de base, modèles RFC 6570 et IDN

## Pourquoi

Un client d'API parle généralement à un seul hôte avec des chemins et paramètres variés. `withBaseUri()` fixe la base et les références relatives sont résolues selon la RFC 3986 ; les modèles RFC 6570 (`/users/{id}{?fields*}`) encodent les variables en toute sécurité, sans concaténation manuelle. Les domaines internationalisés (IDN) sont convertis automatiquement en punycode.

## Utilisation

```php
use CloudCastle\Curl\Client;

$api = Client::create()->withBaseUri('https://api.example.com/v2/');

// GET https://api.example.com/v2/users/42?fields=id,name
$api->request('users/{id}{?fields}', ['id' => 42, 'fields' => ['id', 'name']])->get();

// Host is converted to punycode: https://xn--80ak6aa92e.xn--p1ai/
$api->request('https://пример.рф/')->get();
```

## Cycle de vie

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

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | égalité : 4 |
| URI templates (RFC 6570) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| IDN domains (punycode) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | égalité : 4 |
| **Total** | **3/3** | 2/3 | **3/3** | 0/3 | 0/3 | 0/3 | 2/3 | 0/3 | égalité : 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Uri.md) · [🇬🇧 English](../en/Feature-Uri.md) · [🇩🇪 Deutsch](../de/Feature-Uri.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Uri.md) · [🇮🇹 Italiano](../it/Feature-Uri.md)
