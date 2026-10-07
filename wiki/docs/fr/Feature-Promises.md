[🇷🇺 Русский](../ru/Feature-Promises.md) · [🇬🇧 English](../en/Feature-Promises.md) · [🇩🇪 Deutsch](../de/Feature-Promises.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Promises.md) · [🇮🇹 Italiano](../it/Feature-Promises.md)

# Promesses et asynchronisme

## Pourquoi

`Client::sendAsync()` renvoie une `Promise` avec les chaînes `then`/`otherwise` et les combinateurs `all`, `settle` et `any`. Les requêtes dépendantes se décrivent de façon déclarative et ne sont attendues que là où le résultat est utile ; les lots de requêtes indépendantes passent par le pool `curl_multi`.

## Utilisation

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

## Cycle de vie

```mermaid
stateDiagram-v2
    [*] --> pending: sendAsync
    pending --> fulfilled: wait → response
    pending --> rejected: wait → exception
    fulfilled --> fulfilled: then
    rejected --> fulfilled: otherwise recovered
    rejected --> rejected: then skipped
```

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Promises / async API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | égalité : 4 |
| Concurrent requests (curl_multi) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | égalité : 7 |
| Pool results as they complete | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | égalité : 5 |
| **Total** | **3/3** | **3/3** | **3/3** | 2/3 | 2/3 | 2/3 | 1/3 | 1/3 | égalité : 3 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Promises.md) · [🇬🇧 English](../en/Feature-Promises.md) · [🇩🇪 Deutsch](../de/Feature-Promises.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Promises.md) · [🇮🇹 Italiano](../it/Feature-Promises.md)
