[🇷🇺 Русский](../ru/Feature-Proxy.md) · [🇬🇧 English](../en/Feature-Proxy.md) · [🇩🇪 Deutsch](../de/Feature-Proxy.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Proxy.md) · [🇮🇹 Italiano](../it/Feature-Proxy.md)

# Proxys et rotation

## Pourquoi

Les réseaux d'entreprise, la collecte de données géodistribuée et le contournement des limites exigent des proxys. Les proxys HTTP et SOCKS5 avec authentification et liste d'exclusion `no_proxy` sont pris en charge. `ProxyRotationMiddleware` répartit les requêtes sur un pool de proxys à tour de rôle et bascule automatiquement sur le suivant en cas d'erreur réseau.

## Utilisation

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\ProxyRotationMiddleware;
use CloudCastle\Curl\Proxy;

$client = Client::create(null, new ProxyRotationMiddleware([
    new Proxy('http://proxy-1.example.com:3128', noProxy: 'localhost,.internal'),
    Proxy::socks5('socks5h://proxy-2.example.com:1080', 'user', 'secret'),
]));

$client->request('https://example.org/')->get(); // proxy-1, on failure → proxy-2
```

## Cycle de vie

```mermaid
flowchart LR
    A[Request] --> B[next proxy round-robin]
    B --> C[exchange via proxy]
    C -->|response| D[Response]
    C -->|network failure and failover| E{proxies left?}
    E -->|yes| B
    E -->|no| F[NetworkException]
```

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP proxy | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | égalité : 6 |
| SOCKS proxy | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | égalité : 4 |
| Proxy exclusions (no_proxy) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 3 |
| Proxy rotation | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | égalité : 2 |
| **Total** | **4/4** | 3/4 | 3/4 | 1/4 | 0/4 | 3/4 | 1/4 | 3/4 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Proxy.md) · [🇬🇧 English](../en/Feature-Proxy.md) · [🇩🇪 Deutsch](../de/Feature-Proxy.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Proxy.md) · [🇮🇹 Italiano](../it/Feature-Proxy.md)
