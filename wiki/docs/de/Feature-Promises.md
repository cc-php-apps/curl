[🇷🇺 Русский](../ru/Feature-Promises.md) · [🇬🇧 English](../en/Feature-Promises.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Promises.md) · [🇪🇸 Español](../es/Feature-Promises.md) · [🇮🇹 Italiano](../it/Feature-Promises.md)

# Promises und Asynchronität

## Wozu

`Client::sendAsync()` liefert ein `Promise` mit `then`/`otherwise`-Ketten und den Kombinatoren `all`, `settle` und `any`. Abhängige Anfragen lassen sich deklarativ beschreiben und erst dort abwarten, wo das Ergebnis gebraucht wird; Stapel unabhängiger Anfragen laufen über den `curl_multi`-Pool.

## Verwendung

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

## Lebenszyklus

```mermaid
stateDiagram-v2
    [*] --> pending: sendAsync
    pending --> fulfilled: wait → response
    pending --> rejected: wait → exception
    fulfilled --> fulfilled: then
    rejected --> fulfilled: otherwise recovered
    rejected --> rejected: then skipped
```

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Promises / async API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | Gleichstand: 4 |
| Concurrent requests (curl_multi) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | Gleichstand: 7 |
| Pool results as they complete | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | Gleichstand: 5 |
| **Gesamt** | **3/3** | **3/3** | **3/3** | 2/3 | 2/3 | 2/3 | 1/3 | 1/3 | Gleichstand: 3 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Promises.md) · [🇬🇧 English](../en/Feature-Promises.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Promises.md) · [🇪🇸 Español](../es/Feature-Promises.md) · [🇮🇹 Italiano](../it/Feature-Promises.md)
