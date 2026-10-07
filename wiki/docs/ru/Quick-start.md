**🇷🇺 Русский** · [🇬🇧 English](../en/Quick-start.md) · [🇩🇪 Deutsch](../de/Quick-start.md) · [🇫🇷 Français](../fr/Quick-start.md) · [🇪🇸 Español](../es/Quick-start.md) · [🇮🇹 Italiano](../it/Quick-start.md)

# Быстрый старт

## Установка

```bash
composer require cloud-castle/curl
```

Требования: PHP 8.1+, `ext-curl`, `ext-json`, `ext-dom`/`ext-libxml` (для разбора
XML). Вместе с пакетом ставятся парсеры экосистемы cloud-castle
(`parser-json`/`xml`/`yaml`/`neon`) — они используются для разбора тела ответа.

## Первый запрос

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://api.example.com/status')->get();

echo $response->status();      // 200
echo $response;                // сырое тело ответа (Response — Stringable)
$data = $response->json();     // массив из JSON
$auto = $response->parsed();   // авторазбор по Content-Type (JSON/XML/YAML/NEON) или строка
```

Тело можно разобрать явно: `json()`, `xml()`, `yaml()`, `neon()` — или доверить
формат автоопределению через `parsed()`. Подробнее — [Разбор ответа](Feature-Parsing.md).

## Методы и тело

```php
$response = Curl::request('https://api.example.com/users')
    ->withHeader('Accept', 'application/json')
    ->withJson(['name' => 'Ада', 'role' => 'admin'])
    ->post();
```

Доступны `get`, `post`, `put`, `patch`, `delete`, `head`, `options`.

## Аутентификация

```php
Curl::request($url)->withBearerToken('токен')->get();
Curl::request($url)->withBasicAuth('user', 'pass')->get();
```

## Ретраи, таймауты, редиректы

```php
Curl::request($url)
    ->withTimeout(5.0)
    ->withRetries(3)             // экспоненциальный backoff + Retry-After
    ->withRedirects(5)           // повторная проверка SSRF на каждом хопе
    ->get();
```

## Параллельный пул

```php
use CloudCastle\Curl\Curl;

$pool = Curl::pool(concurrency: 20);
$pool->add('a', Curl::request('https://a.example')->build());
$pool->add('b', Curl::request('https://b.example')->build());

foreach ($pool->send() as $key => $result) {
    if ($result->isFulfilled()) {
        echo $key, ': ', $result->responseOrThrow()->status(), PHP_EOL;
    }
}
```

## Потоковая загрузка в файл

```php
Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')   // тело не буферизуется в память
    ->withResumeFrom(1024)       // докачка с байта 1024
    ->withProgress(function (int $total, int $done): void {
        // индикатор прогресса
    })
    ->get();
```

## Отправка файлов

```php
Curl::request('https://api.example.com/upload')
    ->withMultipart(
        ['title' => 'Отчёт'],                // текстовые поля
        ['document' => '/path/report.pdf']   // файл (можно список — files[])
    )
    ->post();
```

Подробнее — [Загрузка файлов](Feature-Uploads.md): несколько файлов, MIME-тип и
имя, отправка из памяти, потоковая выгрузка больших файлов.

## Дальше

- [Возможности](Features.md) — страница на каждую возможность
- [Сравнение с аналогами](Comparison.md)
- [Архитектура](Architecture.md)
- [Тестирование и качество](Testing.md)

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Quick-start.md) · [🇩🇪 Deutsch](../de/Quick-start.md) · [🇫🇷 Français](../fr/Quick-start.md) · [🇪🇸 Español](../es/Quick-start.md) · [🇮🇹 Italiano](../it/Quick-start.md)
