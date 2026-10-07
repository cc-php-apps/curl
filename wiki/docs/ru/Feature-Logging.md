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

### Отладочный журнал cURL с маскированием

Сырой `Tuning(debug: $stream)` отдаёт вывод `CURLOPT_VERBOSE` как есть — с заголовками
`Authorization`, cookie и паролями в URL. `VerboseLog` пишет тот же журнал через
`Redactor::redactLog()`: значения чувствительных заголовков, `user:pass@` в адресах и
строки-секреты редактора заменяются на `***`. Приёмник — поток, функция или PSR-3 логгер
(уровень debug, сообщение `curl.verbose`, текст в контексте `output`). Журнал сбрасывается
после каждого обмена — и в `send()`, и в пуле; строка, которую cURL ещё не дописал, ждёт
следующего сброса, поэтому заголовок с секретом не разрезается.

```php
use CloudCastle\Curl\RequestOptions;
use CloudCastle\Curl\Security\Redactor;
use CloudCastle\Curl\Tuning;
use CloudCastle\Curl\VerboseLog;

$log = new VerboseLog($logger, (new Redactor(['X-ClickHouse-Key']))->withSecret($password));
$client = Client::create((new RequestOptions())->with(tuning: new Tuning(verbose: $log)));
// > Authorization: ***
// > X-ClickHouse-Key: ***
```

Текст сетевой ошибки без метода и URL — `NetworkException::reason()`: удобно, когда в строке
запроса бывают значения параметров, которые нельзя показывать.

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
