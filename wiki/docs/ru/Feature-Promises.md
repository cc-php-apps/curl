**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Promises.md) · [🇩🇪 Deutsch](../de/Feature-Promises.md) · [🇫🇷 Français](../fr/Feature-Promises.md) · [🇪🇸 Español](../es/Feature-Promises.md) · [🇮🇹 Italiano](../it/Feature-Promises.md)

# Промисы и асинхронность

## Зачем

`Client::sendAsync()` возвращает `Promise` с цепочками `then`/`otherwise` и комбинаторами `all`, `settle`, `any`. Это позволяет описывать зависимые запросы декларативно и ждать результат только там, где он нужен, а пачки независимых запросов выполнять через пул `curl_multi`.

## Как использовать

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

## Жизненный цикл

```mermaid
stateDiagram-v2
    [*] --> pending: sendAsync
    pending --> fulfilled: wait → ответ
    pending --> rejected: wait → исключение
    fulfilled --> fulfilled: then
    rejected --> fulfilled: otherwise восстановил
    rejected --> rejected: then пропускает
```

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Промисы / асинхронный API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | поровну: 4 |
| Параллельные запросы (curl_multi) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | поровну: 7 |
| Результаты пула по мере готовности | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | поровну: 5 |
| **Всего** | **3/3** | **3/3** | **3/3** | 2/3 | 2/3 | 2/3 | 1/3 | 1/3 | поровну: 3 |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Promises.md) · [🇩🇪 Deutsch](../de/Feature-Promises.md) · [🇫🇷 Français](../fr/Feature-Promises.md) · [🇪🇸 Español](../es/Feature-Promises.md) · [🇮🇹 Italiano](../it/Feature-Promises.md)
