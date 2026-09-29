[🇷🇺 Русский](../ru/Feature-Uri.md) · [🇬🇧 English](../en/Feature-Uri.md) · [🇩🇪 Deutsch](../de/Feature-Uri.md) · [🇫🇷 Français](../fr/Feature-Uri.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Uri.md)

# URI base, plantillas RFC 6570 e IDN

## Por qué

Un cliente de API suele hablar con un solo host con rutas y parámetros distintos. `withBaseUri()` fija la base y las referencias relativas se resuelven según RFC 3986; las plantillas RFC 6570 (`/users/{id}{?fields*}`) codifican las variables de forma segura, sin concatenar cadenas a mano. Los dominios internacionalizados (IDN) se convierten automáticamente a punycode.

## Cómo usarlo

```php
use CloudCastle\Curl\Client;

$api = Client::create()->withBaseUri('https://api.example.com/v2/');

// GET https://api.example.com/v2/users/42?fields=id,name
$api->request('users/{id}{?fields}', ['id' => 42, 'fields' => ['id', 'name']])->get();

// Host is converted to punycode: https://xn--80ak6aa92e.xn--p1ai/
$api->request('https://пример.рф/')->get();
```

## Ciclo de vida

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

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | empate: 4 |
| URI templates (RFC 6570) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| IDN domains (punycode) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | empate: 4 |
| **Total** | **3/3** | 2/3 | **3/3** | 0/3 | 0/3 | 0/3 | 2/3 | 0/3 | empate: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Uri.md) · [🇬🇧 English](../en/Feature-Uri.md) · [🇩🇪 Deutsch](../de/Feature-Uri.md) · [🇫🇷 Français](../fr/Feature-Uri.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Uri.md)
