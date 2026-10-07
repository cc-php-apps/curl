[🇷🇺 Русский](../ru/Feature-Auth.md) · [🇬🇧 English](../en/Feature-Auth.md) · [🇩🇪 Deutsch](../de/Feature-Auth.md) · [🇫🇷 Français](../fr/Feature-Auth.md) · [🇪🇸 Español](../es/Feature-Auth.md) · **🇮🇹 Italiano**

# Autenticazione

## Perché

API diverse richiedono schemi diversi: Basic, Bearer, Digest (RFC 7616), NTLM e WS-Security UsernameToken (WSSE). Tutti sono disponibili in modo uniforme; le credenziali vengono rimosse automaticamente in caso di reindirizzamento verso un altro host e mascherate in errori, log ed esportazione in comando `curl`.

## Come usarlo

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

## Ciclo di vita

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

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Basic authentication | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | pari: 6 |
| Bearer token | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | pari: 3 |
| Digest authentication | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ❌ | ✅ | pari: 4 |
| NTLM authentication | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 3 |
| WSSE authentication | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| **Totale** | **5/5** | 3/5 | 3/5 | 4/5 | 0/5 | 2/5 | 1/5 | 3/5 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Auth.md) · [🇬🇧 English](../en/Feature-Auth.md) · [🇩🇪 Deutsch](../de/Feature-Auth.md) · [🇫🇷 Français](../fr/Feature-Auth.md) · [🇪🇸 Español](../es/Feature-Auth.md) · **🇮🇹 Italiano**
