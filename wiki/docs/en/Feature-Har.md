[🇷🇺 Русский](../ru/Feature-Har.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Har.md) · [🇫🇷 Français](../fr/Feature-Har.md) · [🇪🇸 Español](../es/Feature-Har.md) · [🇮🇹 Italiano](../it/Feature-Har.md)

# HAR: export and replay

## Why

HAR is the standard HTTP log format understood by browser DevTools and analysers. `HarExporter` saves the request history as HAR 1.2 with secrets redacted — for debugging and bug reports. `HarHandler` replays recorded responses instead of the network: deterministic tests and offline work.

## How to use

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Har\HarExporter;
use CloudCastle\Curl\Har\HarHandler;
use CloudCastle\Curl\Middleware\HistoryMiddleware;

$history = new HistoryMiddleware();
$client = Client::create(null, $history);
$client->request('https://api.example.com/users')->get();
file_put_contents('session.har', (new HarExporter())->export($history));

// Later, in tests: the same responses without the network.
$replay = Client::create()->withHandler(HarHandler::fromFile('session.har'));
$replay->request('https://api.example.com/users')->get();
```

## Lifecycle

```mermaid
flowchart LR
    A[HistoryMiddleware] --> B[HarExporter: HAR 1.2 + redaction]
    B --> C[session.har]
    C --> D[HarHandler::fromFile]
    D --> E{METHOD URL recorded?}
    E -->|yes| F[recorded Response]
    E -->|no| G[RequestException]
```

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HAR replay | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| HAR export | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| **Total** | **2/2** | 0/2 | 1/2 | 0/2 | 0/2 | 0/2 | 0/2 | 0/2 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Har.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Har.md) · [🇫🇷 Français](../fr/Feature-Har.md) · [🇪🇸 Español](../es/Feature-Har.md) · [🇮🇹 Italiano](../it/Feature-Har.md)
