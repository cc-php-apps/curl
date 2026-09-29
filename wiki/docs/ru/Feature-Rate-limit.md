**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Rate-limit.md) · [🇩🇪 Deutsch](../de/Feature-Rate-limit.md) · [🇫🇷 Français](../fr/Feature-Rate-limit.md) · [🇪🇸 Español](../es/Feature-Rate-limit.md) · [🇮🇹 Italiano](../it/Feature-Rate-limit.md)

# Ограничение частоты запросов

## Зачем

Внешние API банят клиентов, превышающих квоты. `RateLimitMiddleware` держит не более `limit` запросов за скользящее окно `interval` секунд — глобально или отдельно для каждого хоста, — выжидая ровно столько, сколько нужно, вместо ответов `429` и повторов.

## Как использовать

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\RateLimitMiddleware;

// No more than 10 requests per second to each host.
$client = Client::create(null, new RateLimitMiddleware(limit: 10, interval: 1.0, perHost: true));

foreach ($ids as $id) {
    $client->request('https://api.example.com/items/{id}', ['id' => $id])->get();
}
```

## Жизненный цикл

```mermaid
flowchart LR
    A[Request] --> B[очистить отметки старше окна]
    B --> C{отметок < limit?}
    C -->|да| D[записать отметку и отправить]
    C -->|нет| E[пауза до освобождения окна]
    E --> B
```

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Ограничение частоты запросов | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | поровну: 3 |
| Учёт Retry-After | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | поровну: 2 |
| **Всего** | **2/2** | 0/2 | **2/2** | 0/2 | 0/2 | 1/2 | 0/2 | 0/2 | поровну: 2 |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Rate-limit.md) · [🇩🇪 Deutsch](../de/Feature-Rate-limit.md) · [🇫🇷 Français](../fr/Feature-Rate-limit.md) · [🇪🇸 Español](../es/Feature-Rate-limit.md) · [🇮🇹 Italiano](../it/Feature-Rate-limit.md)
