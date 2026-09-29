[🇷🇺 Русский](../ru/Feature-Uri.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Uri.md) · [🇫🇷 Français](../fr/Feature-Uri.md) · [🇪🇸 Español](../es/Feature-Uri.md) · [🇮🇹 Italiano](../it/Feature-Uri.md)

# Base URI, RFC 6570 templates and IDN

## Why

An API client usually talks to one host with different paths and parameters. `withBaseUri()` sets the base and relative references are resolved per RFC 3986; RFC 6570 templates (`/users/{id}{?fields*}`) encode variables safely with no manual string concatenation. Internationalised (IDN) domains are converted to punycode automatically.

## How to use

```php
use CloudCastle\Curl\Client;

$api = Client::create()->withBaseUri('https://api.example.com/v2/');

// GET https://api.example.com/v2/users/42?fields=id,name
$api->request('users/{id}{?fields}', ['id' => 42, 'fields' => ['id', 'name']])->get();

// Host is converted to punycode: https://xn--80ak6aa92e.xn--p1ai/
$api->request('https://пример.рф/')->get();
```

## Lifecycle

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

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | tie: 4 |
| URI templates (RFC 6570) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| IDN domains (punycode) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | tie: 4 |
| **Total** | **3/3** | 2/3 | **3/3** | 0/3 | 0/3 | 0/3 | 2/3 | 0/3 | tie: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Uri.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Uri.md) · [🇫🇷 Français](../fr/Feature-Uri.md) · [🇪🇸 Español](../es/Feature-Uri.md) · [🇮🇹 Italiano](../it/Feature-Uri.md)
