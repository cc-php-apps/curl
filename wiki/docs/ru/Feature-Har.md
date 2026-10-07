**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Har.md) · [🇩🇪 Deutsch](../de/Feature-Har.md) · [🇫🇷 Français](../fr/Feature-Har.md) · [🇪🇸 Español](../es/Feature-Har.md) · [🇮🇹 Italiano](../it/Feature-Har.md)

# HAR: экспорт и воспроизведение

## Зачем

HAR — стандартный формат журнала HTTP, который открывают DevTools браузеров и анализаторы. `HarExporter` сохраняет историю запросов в HAR 1.2 с маскированием секретов — для отладки и отчётов о проблемах. `HarHandler` воспроизводит записанные ответы вместо сети: детерминированные тесты и работа офлайн.

## Как использовать

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Har\HarExporter;
use CloudCastle\Curl\Har\HarHandler;
use CloudCastle\Curl\Middleware\HistoryMiddleware;

$history = new HistoryMiddleware();
$client = Client::create(null, $history);
$client->request('https://api.example.com/users')->get();
file_put_contents('session.har', (new HarExporter())->export($history));

// Later, in tests: the same responses without the network.
$replay = Client::create()->withHandler(HarHandler::fromFile('session.har'));
$replay->request('https://api.example.com/users')->get();
```

## Жизненный цикл

```mermaid
flowchart LR
    A[HistoryMiddleware] --> B[HarExporter: HAR 1.2 + маскирование]
    B --> C[session.har]
    C --> D[HarHandler::fromFile]
    D --> E{запрос METHOD URL записан?}
    E -->|да| F[записанный Response]
    E -->|нет| G[RequestException]
```

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Воспроизведение HAR | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | поровну: 2 |
| Экспорт HAR | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| **Всего** | **2/2** | 0/2 | 1/2 | 0/2 | 0/2 | 0/2 | 0/2 | 0/2 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Har.md) · [🇩🇪 Deutsch](../de/Feature-Har.md) · [🇫🇷 Français](../fr/Feature-Har.md) · [🇪🇸 Español](../es/Feature-Har.md) · [🇮🇹 Italiano](../it/Feature-Har.md)
