**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Fluent-API.md) · [🇩🇪 Deutsch](../de/Feature-Fluent-API.md) · [🇫🇷 Français](../fr/Feature-Fluent-API.md) · [🇪🇸 Español](../es/Feature-Fluent-API.md) · [🇮🇹 Italiano](../it/Feature-Fluent-API.md)

# Текучий API запроса

`PendingRequest` — неизменяемый (immutable) конструктор: каждый вызов `with*`
возвращает новый экземпляр, не меняя исходный. Это делает заготовку запроса
безопасной для переиспользования и потокобезопасной по значению.

```php
use CloudCastle\Curl\Curl;

$base = Curl::request('https://api.example.com')
    ->withBearerToken('токен')
    ->withHeader('Accept', 'application/json')
    ->withTimeout(10.0);

// Ветвление без влияния на $base.
$users  = $base->withQuery(['page' => 1])->get();
$create = $base->withJson(['name' => 'Ада'])->post();
```

Терминальные методы — `get`, `post`, `put`, `patch`, `delete`, `head`,
`options`, `send` (выполняют обмен) и `build` (возвращает неизменяемый
`Request` для пула). Отдельно `toCurlCommand()` печатает эквивалентную команду
`curl` (по умолчанию — с маскированием секретов).

## Жизненный цикл

```mermaid
flowchart LR
    A[Curl::request URL] --> B[PendingRequest]
    B -->|withHeader/withJson/…| B
    B -->|build| C[Request: неизменяемый]
    B -->|get/post/…/send| D[Client.send]
    B -->|toCurlCommand| E[строка curl]
    C --> F[Pool]
    D --> G[Response]
```

## Почему неизменяемость

- Общую заготовку (`$base`) нельзя случайно испортить в одной ветке кода.
- Каждый `with*` документирует ровно одно изменение.
- Значение легко кэшировать и переиспользовать между запросами.

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Текучий построитель запроса | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Базовый URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | поровну: 4 |
| Шаблоны URI (RFC 6570) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | поровну: 2 |
| IDN-домены (punycode) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | поровну: 4 |
| Исключения на 4xx/5xx | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | поровну: 4 |
| Проброс опций cURL | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | поровну: 7 |
| Задержка перед отправкой | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | поровну: 2 |
| **Всего** | **7/7** | 5/7 | 5/7 | 1/7 | 1/7 | 1/7 | 4/7 | 1/7 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Fluent-API.md) · [🇩🇪 Deutsch](../de/Feature-Fluent-API.md) · [🇫🇷 Français](../fr/Feature-Fluent-API.md) · [🇪🇸 Español](../es/Feature-Fluent-API.md) · [🇮🇹 Italiano](../it/Feature-Fluent-API.md)
