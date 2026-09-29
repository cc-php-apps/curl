**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Streaming.md) · [🇩🇪 Deutsch](../de/Feature-Streaming.md) · [🇫🇷 Français](../fr/Feature-Streaming.md) · [🇪🇸 Español](../es/Feature-Streaming.md) · [🇮🇹 Italiano](../it/Feature-Streaming.md)

# Потоковая передача

## Загрузка в файл без буфера

`withSink()` направляет тело ответа прямо в файл или в колбэк — тело не
буферизуется в память целиком. Так скачивание файла в гигабайты обходится
постоянной памятью.

```php
use CloudCastle\Curl\Curl;

Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')
    ->get();

// либо потоковая обработка чанков
Curl::request('https://example.com/events')
    ->withSink(function (string $chunk): void {
        // обработать очередной фрагмент
    })
    ->get();
```

## Докачка (resume)

`withResumeFrom()` продолжает загрузку с указанного смещения (заголовок
`Range`), дописывая в существующий файл-приёмник.

```php
$offset = is_file('/tmp/big.iso') ? filesize('/tmp/big.iso') : 0;

Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')
    ->withResumeFrom((int) $offset)
    ->get();
```

## Прогресс

```php
Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')
    ->withProgress(function (int $downloadTotal, int $downloadedNow): void {
        // индикатор прогресса
    })
    ->get();
```

## Выгрузка файла без буфера

Тело-файл передаётся потоком через `withFile()` (`Body::fromFile()`) — без чтения
в память. Обычно это `PUT`; поддерживаются докачка и прогресс.

```php
Curl::request('https://storage.example.com/o/big.iso')
    ->withFile('/tmp/big.iso', 'application/octet-stream')
    ->put();
```

Для загрузки файлов через форму (`multipart/form-data`), нескольких файлов и
отправки из памяти см. [Загрузку файлов](Feature-Uploads.md).

## Жизненный цикл

```mermaid
flowchart TD
    A[withSink: файл или колбэк] --> B[withResumeFrom?]
    B -->|да| C[заголовок Range + дозапись]
    B -->|нет| D[запись с начала / усечение]
    C --> E[приём тела чанками]
    D --> E
    E --> F[withProgress: колбэк на каждом шаге]
    F --> G{превышен лимит размера?}
    G -->|да| H[ResponseSizeException]
    G -->|нет| I[Response: sinkPath или тело]
```

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Потоковая загрузка в файл | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | поровну: 5 |
| Обработчик фрагментов тела | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | поровну: 4 |
| Докачка (Range) | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | поровну: 2 |
| Сегментная параллельная загрузка | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | поровну: 2 |
| Прогресс передачи | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | поровну: 5 |
| Лимит размера ответа | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | поровну: 2 |
| Server-Sent Events | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | поровну: 2 |
| Проверка заголовков до приёма тела | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | поровну: 3 |
| Досрочное прерывание приёма | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | поровну: 3 |
| **Всего** | **9/9** | 5/9 | 6/9 | 0/9 | 0/9 | 4/9 | 4/9 | 5/9 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Streaming.md) · [🇩🇪 Deutsch](../de/Feature-Streaming.md) · [🇫🇷 Français](../fr/Feature-Streaming.md) · [🇪🇸 Español](../es/Feature-Streaming.md) · [🇮🇹 Italiano](../it/Feature-Streaming.md)
