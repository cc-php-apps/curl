**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Retries.md) · [🇩🇪 Deutsch](../de/Feature-Retries.md) · [🇫🇷 Français](../fr/Feature-Retries.md) · [🇪🇸 Español](../es/Feature-Retries.md) · [🇮🇹 Italiano](../it/Feature-Retries.md)

# Ретраи с экспоненциальным backoff

Повтор выполняется при сетевой ошибке и при ответах, которые сервер считает
временными (по умолчанию `429`, `500`, `502`, `503`, `504`). Задержка растёт экспоненциально с
джиттером, а при наличии заголовка `Retry-After` уважается указанное сервером
время ожидания.

```php
use CloudCastle\Curl\Curl;

Curl::request('https://api.example.com/orders')
    ->withRetries(3)   // до 3 повторов
    ->post();
```

Тонкая настройка задержек — через `Backoff`, а политика (какие ответы
повторять) — через `RetryPolicy`:

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\Retry\Backoff;

Curl::request($url)
    ->withRetries(5, new Backoff(baseDelay: 0.2, multiplier: 2.0, maxDelay: 10.0))
    ->get();
```

## Жизненный цикл

```mermaid
flowchart TD
    A[запрос] --> B[выполнить обмен]
    B --> C{успех или неповторяемый ответ?}
    C -->|да| D[вернуть Response]
    C -->|нет| E{остались попытки?}
    E -->|нет| F[вернуть последний ответ / бросить исключение]
    E -->|да| G{есть Retry-After?}
    G -->|да| H[ждать указанное сервером время]
    G -->|нет| I[ждать base × multiplier^попытка + джиттер]
    H --> B
    I --> B
```

## Retry-After

Поддерживаются оба формата заголовка: число секунд и HTTP-дата. Указанная
сервером задержка имеет приоритет над расчётной — это снижает риск усугубить
перегрузку сервиса.

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Повтор запросов | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | поровну: 4 |
| Экспоненциальный backoff с джиттером | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | поровну: 2 |
| Учёт Retry-After | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | поровну: 2 |
| **Всего** | **3/3** | 1/3 | **3/3** | 0/3 | 0/3 | 1/3 | 0/3 | 0/3 | поровну: 2 |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Retries.md) · [🇩🇪 Deutsch](../de/Feature-Retries.md) · [🇫🇷 Français](../fr/Feature-Retries.md) · [🇪🇸 Español](../es/Feature-Retries.md) · [🇮🇹 Italiano](../it/Feature-Retries.md)
