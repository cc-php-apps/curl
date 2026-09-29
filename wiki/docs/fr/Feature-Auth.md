[🇷🇺 Русский](../ru/Feature-Auth.md) · [🇬🇧 English](../en/Feature-Auth.md) · [🇩🇪 Deutsch](../de/Feature-Auth.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Auth.md) · [🇮🇹 Italiano](../it/Feature-Auth.md)

# Authentification

## Pourquoi

Les API exigent des schémas différents : Basic, Bearer, Digest (RFC 7616), NTLM et WS-Security UsernameToken (WSSE). Tous sont disponibles de manière uniforme ; les identifiants sont retirés automatiquement lors d'une redirection vers un autre hôte et masqués dans les erreurs, les journaux et l'export en commande `curl`.

## Utilisation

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

## Cycle de vie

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

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Basic authentication | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | égalité : 6 |
| Bearer token | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | égalité : 3 |
| Digest authentication | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ❌ | ✅ | égalité : 4 |
| NTLM authentication | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 3 |
| WSSE authentication | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| **Total** | **5/5** | 3/5 | 3/5 | 4/5 | 0/5 | 2/5 | 1/5 | 3/5 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Auth.md) · [🇬🇧 English](../en/Feature-Auth.md) · [🇩🇪 Deutsch](../de/Feature-Auth.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Auth.md) · [🇮🇹 Italiano](../it/Feature-Auth.md)
