[🇷🇺 Русский](../ru/Feature-Stream-transport.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Stream-transport.md) · [🇫🇷 Français](../fr/Feature-Stream-transport.md) · [🇪🇸 Español](../es/Feature-Stream-transport.md) · [🇮🇹 Italiano](../it/Feature-Stream-transport.md)

# Transport without ext-curl

## Why

Some hosts disable the cURL extension. `StreamHandler` performs the same requests through the PHP stream wrapper (`http://`, `https://`) with the same API, strict TLS, proxies, Basic/Bearer, size limit, progress and streaming output. Features the wrapper cannot do safely (SOCKS, Digest, NTLM) are rejected explicitly rather than silently performed insecurely.

## How to use

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Stream\StreamHandler;

$client = Client::create()->withHandler(new StreamHandler());

$client->request('https://api.example.com/report.csv')
    ->withSink('/tmp/report.csv')
    ->withMaxResponseSize(50 * 1024 * 1024)
    ->get();
```

## Lifecycle

```mermaid
flowchart TD
    A[Request] --> B[StreamContextFactory: method, headers, body, TLS, proxy, auth]
    B -->|SOCKS/Digest/NTLM| X[RequestException]
    B --> C[fopen with stream context]
    C -->|failure| D[NetworkException with redaction]
    C --> E[response headers from wrapper_data]
    E --> F[read in chunks: limit, progress, sink]
    F -->|timeout| G[TimeoutException]
    F --> H[Response + Timing]
```

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Transport without ext-curl | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | tie: 5 |
| **Total** | **1/1** | **1/1** | **1/1** | **1/1** | 0/1 | 0/1 | **1/1** | 0/1 | tie: 5 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Stream-transport.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Stream-transport.md) · [🇫🇷 Français](../fr/Feature-Stream-transport.md) · [🇪🇸 Español](../es/Feature-Stream-transport.md) · [🇮🇹 Italiano](../it/Feature-Stream-transport.md)
