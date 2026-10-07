[🇷🇺 Русский](../ru/Feature-Psr18.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Psr18.md) · [🇫🇷 Français](../fr/Feature-Psr18.md) · [🇪🇸 Español](../es/Feature-Psr18.md) · [🇮🇹 Italiano](../it/Feature-Psr18.md)

# PSR-18 client

## Why

Many SDKs and frameworks accept any `Psr\Http\Client\ClientInterface`. The `Psr18Client` adapter plugs the whole pipeline of the package (retries, redirects, SSRF protection, secret redaction) into such code without rewriting it: a PSR-7 request is converted to the internal one and the response back to PSR-7 via your PSR-17 factories. Network failures are thrown as `NetworkExceptionInterface`, request errors as `RequestExceptionInterface`.

## How to use

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Psr18\Psr18Client;

// Factories are discovered automatically (nyholm, guzzle, laminas, slim, httpsoft)…
$psr18 = Psr18Client::discover(Client::create());

// …or passed explicitly.
$psr18 = new Psr18Client(Client::create(), $responseFactory, $streamFactory);

$response = $psr18->sendRequest($requestFactory->createRequest('GET', 'https://api.example.com/'));
```

## Lifecycle

```mermaid
flowchart LR
    A[PSR-7 RequestInterface] --> B[Psr18Client: to internal Request]
    B --> C[Client pipeline: retries, redirects, SSRF]
    C -->|response| D[ResponseFactory + StreamFactory]
    D --> E[PSR-7 ResponseInterface]
    C -->|network failure| F[NetworkError]
    C -->|request error| G[RequestError]
```

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| PSR-18 client | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | tie: 5 |
| Promises / async API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | tie: 4 |
| **Total** | **2/2** | **2/2** | **2/2** | 1/2 | **2/2** | 0/2 | 0/2 | 0/2 | tie: 4 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Psr18.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Psr18.md) · [🇫🇷 Français](../fr/Feature-Psr18.md) · [🇪🇸 Español](../es/Feature-Psr18.md) · [🇮🇹 Italiano](../it/Feature-Psr18.md)
