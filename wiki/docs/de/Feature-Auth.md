[🇷🇺 Русский](../ru/Feature-Auth.md) · [🇬🇧 English](../en/Feature-Auth.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Auth.md) · [🇪🇸 Español](../es/Feature-Auth.md) · [🇮🇹 Italiano](../it/Feature-Auth.md)

# Authentifizierung

## Wozu

Verschiedene APIs verlangen verschiedene Verfahren: Basic, Bearer, Digest (RFC 7616), NTLM und WS-Security UsernameToken (WSSE). Alle sind einheitlich verfügbar; Zugangsdaten werden bei einer Weiterleitung auf einen anderen Host automatisch entfernt und in Fehlern, Logs und im `curl`-Befehlsexport maskiert.

## Verwendung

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

## Lebenszyklus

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

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Basic authentication | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | Gleichstand: 6 |
| Bearer token | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 3 |
| Digest authentication | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 4 |
| NTLM authentication | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 3 |
| WSSE authentication | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| **Gesamt** | **5/5** | 3/5 | 3/5 | 4/5 | 0/5 | 2/5 | 1/5 | 3/5 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Auth.md) · [🇬🇧 English](../en/Feature-Auth.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Auth.md) · [🇪🇸 Español](../es/Feature-Auth.md) · [🇮🇹 Italiano](../it/Feature-Auth.md)
