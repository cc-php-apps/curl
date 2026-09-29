[🇷🇺 Русский](../ru/Feature-Promises.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Promises.md) · [🇫🇷 Français](../fr/Feature-Promises.md) · [🇪🇸 Español](../es/Feature-Promises.md) · [🇮🇹 Italiano](../it/Feature-Promises.md)

# Promises and async

## Why

`Client::sendAsync()` returns a `Promise` with `then`/`otherwise` chains and the `all`, `settle` and `any` combinators. Dependent requests can be described declaratively and awaited only where the result is needed, while batches of independent requests run through the `curl_multi` pool.

## How to use

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Promise;

$client = Client::create();

$user = $client->sendAsync($client->request('https://api.example.com/user')->build())
    ->then(static fn ($response) => $response->json())
    ->otherwise(static fn (\Throwable $e) => ['error' => $e->getMessage()]);

[$a, $b] = Promise::all([
    $client->sendAsync($client->request('https://api.example.com/a')->build()),
    $client->sendAsync($client->request('https://api.example.com/b')->build()),
])->wait();
```

## Lifecycle

```mermaid
stateDiagram-v2
    [*] --> pending: sendAsync
    pending --> fulfilled: wait → response
    pending --> rejected: wait → exception
    fulfilled --> fulfilled: then
    rejected --> fulfilled: otherwise recovered
    rejected --> rejected: then skipped
```

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Promises / async API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | tie: 4 |
| Concurrent requests (curl_multi) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | tie: 7 |
| Pool results as they complete | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | tie: 5 |
| **Total** | **3/3** | **3/3** | **3/3** | 2/3 | 2/3 | 2/3 | 1/3 | 1/3 | tie: 3 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Promises.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Promises.md) · [🇫🇷 Français](../fr/Feature-Promises.md) · [🇪🇸 Español](../es/Feature-Promises.md) · [🇮🇹 Italiano](../it/Feature-Promises.md)
