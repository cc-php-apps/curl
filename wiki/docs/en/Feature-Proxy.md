[🇷🇺 Русский](../ru/Feature-Proxy.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Proxy.md) · [🇫🇷 Français](../fr/Feature-Proxy.md) · [🇪🇸 Español](../es/Feature-Proxy.md) · [🇮🇹 Italiano](../it/Feature-Proxy.md)

# Proxies and rotation

## Why

Corporate networks, geo-distributed data collection and rate-limit avoidance require proxies. HTTP and SOCKS5 proxies with authentication and a `no_proxy` exclusion list are supported. `ProxyRotationMiddleware` spreads requests over a pool of proxies round-robin and automatically fails over to the next one on a network error.

## How to use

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

## Lifecycle

```mermaid
flowchart LR
    A[Request] --> B[next proxy round-robin]
    B --> C[exchange via proxy]
    C -->|response| D[Response]
    C -->|network failure and failover| E{proxies left?}
    E -->|yes| B
    E -->|no| F[NetworkException]
```

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP proxy | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | tie: 6 |
| SOCKS proxy | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | tie: 4 |
| Proxy exclusions (no_proxy) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 3 |
| Proxy rotation | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | tie: 2 |
| **Total** | **4/4** | 3/4 | 3/4 | 1/4 | 0/4 | 3/4 | 1/4 | 3/4 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Proxy.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Proxy.md) · [🇫🇷 Français](../fr/Feature-Proxy.md) · [🇪🇸 Español](../es/Feature-Proxy.md) · [🇮🇹 Italiano](../it/Feature-Proxy.md)
