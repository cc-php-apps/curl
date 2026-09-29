[🇷🇺 Русский](../ru/Feature-Promises.md) · [🇬🇧 English](../en/Feature-Promises.md) · [🇩🇪 Deutsch](../de/Feature-Promises.md) · [🇫🇷 Français](../fr/Feature-Promises.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Promises.md)

# Promesas y asincronía

## Por qué

`Client::sendAsync()` devuelve una `Promise` con cadenas `then`/`otherwise` y los combinadores `all`, `settle` y `any`. Las peticiones dependientes se describen de forma declarativa y se esperan solo donde se necesita el resultado; los lotes de peticiones independientes se ejecutan con el pool `curl_multi`.

## Cómo usarlo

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

## Ciclo de vida

```mermaid
stateDiagram-v2
    [*] --> pending: sendAsync
    pending --> fulfilled: wait → response
    pending --> rejected: wait → exception
    fulfilled --> fulfilled: then
    rejected --> fulfilled: otherwise recovered
    rejected --> rejected: then skipped
```

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Promises / async API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | empate: 4 |
| Concurrent requests (curl_multi) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | empate: 7 |
| Pool results as they complete | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | empate: 5 |
| **Total** | **3/3** | **3/3** | **3/3** | 2/3 | 2/3 | 2/3 | 1/3 | 1/3 | empate: 3 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Promises.md) · [🇬🇧 English](../en/Feature-Promises.md) · [🇩🇪 Deutsch](../de/Feature-Promises.md) · [🇫🇷 Français](../fr/Feature-Promises.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Promises.md)
