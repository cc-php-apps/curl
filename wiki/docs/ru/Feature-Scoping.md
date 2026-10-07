**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Scoping.md) · [🇩🇪 Deutsch](../de/Feature-Scoping.md) · [🇫🇷 Français](../fr/Feature-Scoping.md) · [🇪🇸 Español](../es/Feature-Scoping.md) · [🇮🇹 Italiano](../it/Feature-Scoping.md)

# Настройки по шаблону URL

## Зачем

Один клиент часто обслуживает несколько API с разными токенами, таймаутами и заголовками. `ScopingMiddleware` применяет преобразование запроса только к адресам, совпавшим с регулярным выражением, — секрет одного сервиса никогда не уйдёт на другой.

## Как использовать

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\ScopingMiddleware;

$client = Client::create(null, new ScopingMiddleware([
    '~^https://api\.github\.com/~' => static fn ($request) => $request->withHeaders(
        $request->headers()->with('Authorization', 'Bearer ' . $githubToken),
    ),
    '~^https://slow\.example\.com/~' => static fn ($request) => $request->withOptions(
        $request->options()->with(timeout: 120.0),
    ),
]));
```

## Жизненный цикл

```mermaid
flowchart LR
    A[Request] --> B{URL совпал с шаблоном?}
    B -->|да| C[применить преобразование области]
    B -->|нет| D[без изменений]
    C --> E[следующее звено]
    D --> E
```

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Настройки по шаблону URL (скоупинг) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | поровну: 2 |
| Базовый URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | поровну: 4 |
| **Всего** | **2/2** | 1/2 | **2/2** | 0/2 | 0/2 | 0/2 | 1/2 | 0/2 | поровну: 2 |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Scoping.md) · [🇩🇪 Deutsch](../de/Feature-Scoping.md) · [🇫🇷 Français](../fr/Feature-Scoping.md) · [🇪🇸 Español](../es/Feature-Scoping.md) · [🇮🇹 Italiano](../it/Feature-Scoping.md)
