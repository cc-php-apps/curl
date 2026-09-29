**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Stream-transport.md) · [🇩🇪 Deutsch](../de/Feature-Stream-transport.md) · [🇫🇷 Français](../fr/Feature-Stream-transport.md) · [🇪🇸 Español](../es/Feature-Stream-transport.md) · [🇮🇹 Italiano](../it/Feature-Stream-transport.md)

# Транспорт без ext-curl

## Зачем

На некоторых хостингах расширение cURL отключено. `StreamHandler` выполняет те же запросы через потоковую обёртку PHP (`http://`, `https://`) с тем же API, строгим TLS, прокси, Basic/Bearer, лимитом размера, прогрессом и потоковой записью. Возможности, которые обёртка не умеет безопасно (SOCKS, Digest, NTLM), явно отклоняются, а не выполняются молча небезопасно.

## Как использовать

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Stream\StreamHandler;

$client = Client::create()->withHandler(new StreamHandler());

$client->request('https://api.example.com/report.csv')
    ->withSink('/tmp/report.csv')
    ->withMaxResponseSize(50 * 1024 * 1024)
    ->get();
```

## Жизненный цикл

```mermaid
flowchart TD
    A[Request] --> B[StreamContextFactory: метод, заголовки, тело, TLS, прокси, auth]
    B -->|SOCKS/Digest/NTLM| X[RequestException]
    B --> C[fopen с контекстом потока]
    C -->|сбой| D[NetworkException с маскированием]
    C --> E[заголовки ответа из wrapper_data]
    E --> F[чтение фрагментами: лимит, прогресс, sink]
    F -->|таймаут| G[TimeoutException]
    F --> H[Response + Timing]
```

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Транспорт без ext-curl | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | поровну: 5 |
| **Всего** | **1/1** | **1/1** | **1/1** | **1/1** | 0/1 | 0/1 | **1/1** | 0/1 | поровну: 5 |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Stream-transport.md) · [🇩🇪 Deutsch](../de/Feature-Stream-transport.md) · [🇫🇷 Français](../fr/Feature-Stream-transport.md) · [🇪🇸 Español](../es/Feature-Stream-transport.md) · [🇮🇹 Italiano](../it/Feature-Stream-transport.md)
