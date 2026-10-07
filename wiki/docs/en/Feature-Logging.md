[🇷🇺 Русский](../ru/Feature-Logging.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Logging.md) · [🇫🇷 Français](../fr/Feature-Logging.md) · [🇪🇸 Español](../es/Feature-Logging.md) · [🇮🇹 Italiano](../it/Feature-Logging.md)

# PSR-3 logging

## Why

`LogMiddleware` writes every exchange to any PSR-3 logger: method, URL, status, duration and error. Passwords in URLs and secret parameters are redacted before writing, so logs can safely be shipped to external systems. Success and error levels are configurable.

## How to use

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\LogMiddleware;
use Psr\Log\LogLevel;

$client = Client::create(null, new LogMiddleware($logger, successLevel: LogLevel::DEBUG));

// info: HTTP GET https://user:***@api.example.com/?token=*** → 200 …
$client->request('https://user:secret@api.example.com/?token=abc')->get();
```

## Lifecycle

```mermaid
flowchart LR
    A[Request] --> B[start timer]
    B --> C[next middleware]
    C -->|response| D[redact URL]
    C -->|exception| E[redact URL and error text]
    D --> F[logger->log successLevel]
    E --> G[logger->log errorLevel + rethrow]
```

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| PSR-3 logging | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | tie: 4 |
| Secret redaction in logs and errors | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Timings (DNS/TLS/TTFB) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | tie: 4 |
| **Total** | **3/3** | 2/3 | 2/3 | 1/3 | 0/3 | 1/3 | 0/3 | 1/3 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Logging.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Logging.md) · [🇫🇷 Français](../fr/Feature-Logging.md) · [🇪🇸 Español](../es/Feature-Logging.md) · [🇮🇹 Italiano](../it/Feature-Logging.md)
