**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Sse.md) · [🇩🇪 Deutsch](../de/Feature-Sse.md) · [🇫🇷 Français](../fr/Feature-Sse.md) · [🇪🇸 Español](../es/Feature-Sse.md) · [🇮🇹 Italiano](../it/Feature-Sse.md)

# Server-Sent Events

## Зачем

Потоковые API (уведомления, LLM-ответы, котировки) отдают события в формате `text/event-stream`. `EventSource` разбирает поток по спецификации WHATWG по мере поступления, не накапливая тело, передаёт каждое событие в колбэк и переподключается с `Last-Event-ID` и паузой из поля `retry`.

## Как использовать

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\EventSource\EventSource;
use CloudCastle\Curl\EventSource\ServerSentEvent;

(new EventSource(Client::create(), maxReconnects: 5))->listen(
    'https://api.example.com/stream',
    static function (ServerSentEvent $event): void {
        echo $event->type(), ': ', $event->data(), PHP_EOL;
    },
);
```

## Жизненный цикл

```mermaid
stateDiagram-v2
    [*] --> Подключение
    Подключение --> Приём: 200 text/event-stream
    Приём --> Приём: строка → разбор поля
    Приём --> Событие: пустая строка
    Событие --> Приём: onEvent
    Приём --> Пауза: обрыв
    Пауза --> Подключение: retry + Last-Event-ID
    Пауза --> [*]: превышен maxReconnects
```

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Server-Sent Events | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | поровну: 2 |
| **Всего** | **1/1** | 0/1 | **1/1** | 0/1 | 0/1 | 0/1 | 0/1 | 0/1 | поровну: 2 |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Sse.md) · [🇩🇪 Deutsch](../de/Feature-Sse.md) · [🇫🇷 Français](../fr/Feature-Sse.md) · [🇪🇸 Español](../es/Feature-Sse.md) · [🇮🇹 Italiano](../it/Feature-Sse.md)
