[🇷🇺 Русский](../ru/Feature-Auth.md) · [🇬🇧 English](../en/Feature-Auth.md) · [🇩🇪 Deutsch](../de/Feature-Auth.md) · [🇫🇷 Français](../fr/Feature-Auth.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Auth.md)

# Autenticación

## Por qué

Cada API exige un esquema distinto: Basic, Bearer, Digest (RFC 7616), NTLM y WS-Security UsernameToken (WSSE). Todos están disponibles de forma uniforme; las credenciales se eliminan automáticamente al redirigir a otro host y se enmascaran en errores, registros y en la exportación a comando `curl`.

## Cómo usarlo

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\WsseAuthMiddleware;

$client = Client::create();

$client->request('https://api.example.com/')->withBasicAuth('user', 'secret')->get();
$client->request('https://api.example.com/')->withBearerToken('token')->get();
$client->request('https://api.example.com/')->withDigestAuth('user', 'secret')->get();
$client->request('https://intranet.example.com/')->withNtlmAuth('DOMAIN\\user', 'secret')->get();

$soap = Client::create(null, new WsseAuthMiddleware('user', 'secret'));
```

## Ciclo de vida

```mermaid
flowchart TD
    A[authentication scheme] --> B{type}
    B -->|Basic/Digest/NTLM| C[CURLOPT_HTTPAUTH + USERPWD]
    B -->|Bearer| D[Authorization header]
    B -->|WSSE| E[X-WSSE: nonce + created + SHA-1 digest]
    C --> F[exchange]
    D --> F
    E --> F
    F --> G{redirect to another host?}
    G -->|yes| H[credentials dropped]
    G -->|no| I[kept]
```

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Basic authentication | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | empate: 6 |
| Bearer token | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | empate: 3 |
| Digest authentication | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ❌ | ✅ | empate: 4 |
| NTLM authentication | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 3 |
| WSSE authentication | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| **Total** | **5/5** | 3/5 | 3/5 | 4/5 | 0/5 | 2/5 | 1/5 | 3/5 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Auth.md) · [🇬🇧 English](../en/Feature-Auth.md) · [🇩🇪 Deutsch](../de/Feature-Auth.md) · [🇫🇷 Français](../fr/Feature-Auth.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Auth.md)
