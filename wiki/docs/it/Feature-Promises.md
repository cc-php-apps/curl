[🇷🇺 Русский](../ru/Feature-Promises.md) · [🇬🇧 English](../en/Feature-Promises.md) · [🇩🇪 Deutsch](../de/Feature-Promises.md) · [🇫🇷 Français](../fr/Feature-Promises.md) · [🇪🇸 Español](../es/Feature-Promises.md) · **🇮🇹 Italiano**

# Promise e asincronia

## Perché

`Client::sendAsync()` restituisce una `Promise` con catene `then`/`otherwise` e i combinatori `all`, `settle` e `any`. Le richieste dipendenti si descrivono in modo dichiarativo e si attendono solo dove serve il risultato; i lotti di richieste indipendenti passano dal pool `curl_multi`.

## Come usarlo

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

## Ciclo di vita

```mermaid
stateDiagram-v2
    [*] --> pending: sendAsync
    pending --> fulfilled: wait → response
    pending --> rejected: wait → exception
    fulfilled --> fulfilled: then
    rejected --> fulfilled: otherwise recovered
    rejected --> rejected: then skipped
```

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Promises / async API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | pari: 4 |
| Concurrent requests (curl_multi) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | pari: 7 |
| Pool results as they complete | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | pari: 5 |
| **Totale** | **3/3** | **3/3** | **3/3** | 2/3 | 2/3 | 2/3 | 1/3 | 1/3 | pari: 3 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Promises.md) · [🇬🇧 English](../en/Feature-Promises.md) · [🇩🇪 Deutsch](../de/Feature-Promises.md) · [🇫🇷 Français](../fr/Feature-Promises.md) · [🇪🇸 Español](../es/Feature-Promises.md) · **🇮🇹 Italiano**
