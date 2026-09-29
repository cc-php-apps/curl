[🇷🇺 Русский](../ru/Feature-Proxy.md) · [🇬🇧 English](../en/Feature-Proxy.md) · [🇩🇪 Deutsch](../de/Feature-Proxy.md) · [🇫🇷 Français](../fr/Feature-Proxy.md) · [🇪🇸 Español](../es/Feature-Proxy.md) · **🇮🇹 Italiano**

# Proxy e rotazione

## Perché

Reti aziendali, raccolta dati geodistribuita e aggiramento dei limiti richiedono proxy. Sono supportati proxy HTTP e SOCKS5 con autenticazione e lista di esclusione `no_proxy`. `ProxyRotationMiddleware` distribuisce le richieste su un pool di proxy a rotazione e passa automaticamente al successivo in caso di errore di rete.

## Come usarlo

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

## Ciclo di vita

```mermaid
flowchart LR
    A[Request] --> B[next proxy round-robin]
    B --> C[exchange via proxy]
    C -->|response| D[Response]
    C -->|network failure and failover| E{proxies left?}
    E -->|yes| B
    E -->|no| F[NetworkException]
```

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP proxy | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | pari: 6 |
| SOCKS proxy | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | pari: 4 |
| Proxy exclusions (no_proxy) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 3 |
| Proxy rotation | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | pari: 2 |
| **Totale** | **4/4** | 3/4 | 3/4 | 1/4 | 0/4 | 3/4 | 1/4 | 3/4 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Proxy.md) · [🇬🇧 English](../en/Feature-Proxy.md) · [🇩🇪 Deutsch](../de/Feature-Proxy.md) · [🇫🇷 Français](../fr/Feature-Proxy.md) · [🇪🇸 Español](../es/Feature-Proxy.md) · **🇮🇹 Italiano**
