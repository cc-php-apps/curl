**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Testing-tools.md) · [🇩🇪 Deutsch](../de/Feature-Testing-tools.md) · [🇫🇷 Français](../fr/Feature-Testing-tools.md) · [🇪🇸 Español](../es/Feature-Testing-tools.md) · [🇮🇹 Italiano](../it/Feature-Testing-tools.md)

# Инструменты тестирования

## Мок-обработчик

`MockHandler` подменяет транспорт: возвращает заранее заданные ответы (или
бросает исключения), не выходя в сеть. Порядок исходов сохраняется, а
полученные запросы можно проверить.

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Handler\MockHandler;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Headers;

$mock = (new MockHandler())->append(
    new Response(200, 'OK', new Headers(), '{"ok":true}'),
    new Response(500, 'Server Error', new Headers(), ''),
);

$client = Client::create()->withHandler($mock);

$first = $client->request('https://api.example.com/ping')->get();

// Утверждения по отправленному запросу
$sent = $mock->lastRequest();
echo $sent?->method();          // GET
echo $mock->remaining();        // 1 (остался один заготовленный ответ)
```

Исходом может быть и колбэк `callable(Request): Response` — для динамических
ответов, зависящих от запроса.

## Экспорт в команду `curl`

`toCurlCommand()` печатает эквивалентную команду `curl` — удобно для отладки и
воспроизведения бага в терминале. Секреты по умолчанию маскируются.

```php
echo Curl::request('https://api.example.com/orders')
    ->withBearerToken('секрет')
    ->withJson(['status' => 'paid'])
    ->toCurlCommand();
// curl -X POST -H 'Authorization: Bearer ***' -H 'Content-Type: application/json' -d '…' 'https://…'
```

## Жизненный цикл

```mermaid
flowchart TD
    A[MockHandler.append ответы/исключения] --> B[Client.withHandler]
    B --> C[request → send]
    C --> D[MockHandler.handle: вернуть следующий исход]
    D --> E[запрос записан в received]
    E --> F[проверки: lastRequest / received / remaining]
```

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Testing-tools.md) · [🇩🇪 Deutsch](../de/Feature-Testing-tools.md) · [🇫🇷 Français](../fr/Feature-Testing-tools.md) · [🇪🇸 Español](../es/Feature-Testing-tools.md) · [🇮🇹 Italiano](../it/Feature-Testing-tools.md)
