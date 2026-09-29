**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Logging.md) · [🇩🇪 Deutsch](../de/Feature-Logging.md) · [🇫🇷 Français](../fr/Feature-Logging.md) · [🇪🇸 Español](../es/Feature-Logging.md) · [🇮🇹 Italiano](../it/Feature-Logging.md)

# Логирование PSR-3

## Зачем

`LogMiddleware` пишет каждый обмен в любой PSR-3 логгер: метод, адрес, статус, длительность и ошибку. Пароли в URL и секретные параметры маскируются до записи, поэтому логи можно безопасно отправлять во внешние системы. Уровни успеха и ошибки настраиваются.

## Как использовать

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\LogMiddleware;
use Psr\Log\LogLevel;

$client = Client::create(null, new LogMiddleware($logger, successLevel: LogLevel::DEBUG));

// info: HTTP GET https://user:***@api.example.com/?token=*** → 200 …
$client->request('https://user:secret@api.example.com/?token=abc')->get();
```

## Жизненный цикл

```mermaid
flowchart LR
    A[Request] --> B[замер времени]
    B --> C[следующее звено]
    C -->|ответ| D[маскирование URL]
    C -->|исключение| E[маскирование URL и текста ошибки]
    D --> F[logger->log successLevel]
    E --> G[logger->log errorLevel + проброс]
```

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Логирование PSR-3 | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | поровну: 4 |
| Маскирование секретов в логах и ошибках | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Тайминги (DNS/TLS/TTFB) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | поровну: 4 |
| **Всего** | **3/3** | 2/3 | 2/3 | 1/3 | 0/3 | 1/3 | 0/3 | 1/3 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Logging.md) · [🇩🇪 Deutsch](../de/Feature-Logging.md) · [🇫🇷 Français](../fr/Feature-Logging.md) · [🇪🇸 Español](../es/Feature-Logging.md) · [🇮🇹 Italiano](../it/Feature-Logging.md)
