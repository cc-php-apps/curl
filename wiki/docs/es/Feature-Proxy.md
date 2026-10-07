[🇷🇺 Русский](../ru/Feature-Proxy.md) · [🇬🇧 English](../en/Feature-Proxy.md) · [🇩🇪 Deutsch](../de/Feature-Proxy.md) · [🇫🇷 Français](../fr/Feature-Proxy.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Proxy.md)

# Proxies y rotación

## Por qué

Las redes corporativas, la recogida de datos geodistribuida y la evasión de límites requieren proxies. Se admiten proxies HTTP y SOCKS5 con autenticación y lista de exclusión `no_proxy`. `ProxyRotationMiddleware` reparte las peticiones entre un pool de proxies por turnos y cambia automáticamente al siguiente ante un error de red.

## Cómo usarlo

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

## Ciclo de vida

```mermaid
flowchart LR
    A[Request] --> B[next proxy round-robin]
    B --> C[exchange via proxy]
    C -->|response| D[Response]
    C -->|network failure and failover| E{proxies left?}
    E -->|yes| B
    E -->|no| F[NetworkException]
```

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP proxy | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | empate: 6 |
| SOCKS proxy | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | empate: 4 |
| Proxy exclusions (no_proxy) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 3 |
| Proxy rotation | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | empate: 2 |
| **Total** | **4/4** | 3/4 | 3/4 | 1/4 | 0/4 | 3/4 | 1/4 | 3/4 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Proxy.md) · [🇬🇧 English](../en/Feature-Proxy.md) · [🇩🇪 Deutsch](../de/Feature-Proxy.md) · [🇫🇷 Français](../fr/Feature-Proxy.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Proxy.md)
