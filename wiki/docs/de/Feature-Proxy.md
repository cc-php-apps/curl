[🇷🇺 Русский](../ru/Feature-Proxy.md) · [🇬🇧 English](../en/Feature-Proxy.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Proxy.md) · [🇪🇸 Español](../es/Feature-Proxy.md) · [🇮🇹 Italiano](../it/Feature-Proxy.md)

# Proxys und Rotation

## Wozu

Unternehmensnetze, geografisch verteilte Datenerfassung und das Umgehen von Limits erfordern Proxys. Unterstützt werden HTTP- und SOCKS5-Proxys mit Authentifizierung und einer `no_proxy`-Ausnahmeliste. `ProxyRotationMiddleware` verteilt Anfragen reihum auf einen Proxy-Pool und wechselt bei einem Netzwerkfehler automatisch zum nächsten.

## Verwendung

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

## Lebenszyklus

```mermaid
flowchart LR
    A[Request] --> B[next proxy round-robin]
    B --> C[exchange via proxy]
    C -->|response| D[Response]
    C -->|network failure and failover| E{proxies left?}
    E -->|yes| B
    E -->|no| F[NetworkException]
```

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP proxy | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | Gleichstand: 6 |
| SOCKS proxy | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 4 |
| Proxy exclusions (no_proxy) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 3 |
| Proxy rotation | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | Gleichstand: 2 |
| **Gesamt** | **4/4** | 3/4 | 3/4 | 1/4 | 0/4 | 3/4 | 1/4 | 3/4 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Proxy.md) · [🇬🇧 English](../en/Feature-Proxy.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Proxy.md) · [🇪🇸 Español](../es/Feature-Proxy.md) · [🇮🇹 Italiano](../it/Feature-Proxy.md)
