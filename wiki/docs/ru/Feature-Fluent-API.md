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

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Fluent-API.md) · [🇩🇪 Deutsch](../de/Feature-Fluent-API.md) · [🇫🇷 Français](../fr/Feature-Fluent-API.md) · [🇪🇸 Español](../es/Feature-Fluent-API.md) · [🇮🇹 Italiano](../it/Feature-Fluent-API.md)
