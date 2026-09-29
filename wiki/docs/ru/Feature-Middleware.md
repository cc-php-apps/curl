**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Middleware.md) · [🇩🇪 Deutsch](../de/Feature-Middleware.md) · [🇫🇷 Français](../fr/Feature-Middleware.md) · [🇪🇸 Español](../es/Feature-Middleware.md) · [🇮🇹 Italiano](../it/Feature-Middleware.md)

# Middleware, хуки и история

## Зачем

Сквозные задачи — заголовки, метрики, аудит, трансформации — не должны расползаться по коду вызовов. Конвейер middleware оборачивает каждый обмен: `HookMiddleware` даёт колбэки до отправки, после успеха, ошибки и в любом случае; `HistoryMiddleware` хранит ограниченную историю запросов и ответов с временем выполнения; `HttpErrorMiddleware` превращает 4xx/5xx в `HttpStatusException`.

## Как использовать

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\HistoryMiddleware;
use CloudCastle\Curl\Middleware\HookMiddleware;
use CloudCastle\Curl\Middleware\HttpErrorMiddleware;

$history = new HistoryMiddleware(limit: 50);

$client = Client::create(
    null,
    new HookMiddleware(
        before: static fn ($request) => $request->withHeaders($request->headers()->with('X-Trace', bin2hex(random_bytes(8)))),
        complete: static fn ($request, $response, $error) => $metrics->increment('http.requests'),
    ),
    $history,
    new HttpErrorMiddleware(),
);

$client->request('https://api.example.com/')->get();
$last = $history->last(); // ['request' => …, 'response' => …, 'error' => null, 'started' => …, 'duration' => …]
```

## Жизненный цикл

```mermaid
sequenceDiagram
    participant App as Приложение
    participant Hook as HookMiddleware
    participant Hist as HistoryMiddleware
    participant Err as HttpErrorMiddleware
    participant H as Обработчик
    App->>Hook: Request
    Hook->>Hook: before()
    Hook->>Hist: Request
    Hist->>Err: Request
    Err->>H: Request
    H-->>Err: Response
    Err-->>Hist: Response или HttpStatusException
    Hist-->>Hook: запись в историю
    Hook-->>App: success()/error() + complete()
```

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Middleware / декораторы клиента | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | поровну: 4 |
| Хуки до/после запроса | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | ❌ | поровну: 4 |
| Логирование PSR-3 | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | поровну: 4 |
| История запросов | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | поровну: 4 |
| **Всего** | **4/4** | **4/4** | 3/4 | 3/4 | 0/4 | 1/4 | 1/4 | 0/4 | поровну: 2 |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Middleware.md) · [🇩🇪 Deutsch](../de/Feature-Middleware.md) · [🇫🇷 Français](../fr/Feature-Middleware.md) · [🇪🇸 Español](../es/Feature-Middleware.md) · [🇮🇹 Italiano](../it/Feature-Middleware.md)
