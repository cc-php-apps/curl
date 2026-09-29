**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Uploads.md) · [🇩🇪 Deutsch](../de/Feature-Uploads.md) · [🇫🇷 Français](../fr/Feature-Uploads.md) · [🇪🇸 Español](../es/Feature-Uploads.md) · [🇮🇹 Italiano](../it/Feature-Uploads.md)

# Загрузка файлов

Библиотека отправляет файлы двумя способами:

- **multipart/form-data** — файлы вместе с текстовыми полями формы (загрузка на
  сервер, обычно `POST`). Один файл, несколько файлов, несколько файлов в одном
  поле, управление MIME-типом и именем, отправка из памяти.
- **потоковая выгрузка** — тело запроса целиком равно файлу (обычно `PUT`), файл
  читается потоком без загрузки в память. См. также [Стриминг](Feature-Streaming.md).

## Один файл

Первый аргумент `withMultipart()` — текстовые поля, второй — файлы (карта
«имя поля → путь»). Границу и `Content-Type: multipart/form-data` формирует cURL.

```php
use CloudCastle\Curl\Curl;

Curl::request('https://api.example.com/upload')
    ->withMultipart(
        ['title' => 'Отчёт за август'], // текстовые поля
        ['document' => '/path/report.pdf'] // файл
    )
    ->post();
```

## Несколько файлов

### Под разными полями

Каждый файл — под своим именем поля:

```php
Curl::request('https://api.example.com/upload')
    ->withMultipart(
        ['user_id' => '42'],
        [
            'avatar'   => '/path/avatar.jpg',
            'passport' => '/path/passport.pdf',
            'contract' => '/path/contract.docx',
        ]
    )
    ->post();
```

### Несколько файлов в одном поле

Если сервер ожидает массив файлов в одном поле (`files[]`), передайте список.
Он разворачивается в `files[0]`, `files[1]`, … — как отправила бы HTML-форма
с `<input type="file" name="files[]" multiple>`:

```php
Curl::request('https://api.example.com/gallery')
    ->withMultipart([], [
        'files' => [
            '/path/photo1.jpg',
            '/path/photo2.jpg',
            '/path/photo3.jpg',
        ],
    ])
    ->post();
```

## MIME-тип и имя файла

Простая строка-путь оставляет определение MIME-типа cURL, а именем части берёт
базовое имя файла. Когда сервер требует конкретный `Content-Type` части или
определённое имя, оберните файл в {@see CloudCastle\Curl\UploadFile}:

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\UploadFile;

Curl::request('https://api.example.com/upload')
    ->withMultipart([], [
        'document' => UploadFile::fromPath(
            '/path/tmp-8a3f.bin', // фактический путь на диске
            'application/pdf',    // MIME-тип части
            'report.pdf',         // отправляемое имя файла
        ),
    ])
    ->post();
```

`UploadFile` можно свободно смешивать со строками-путями и использовать внутри
списка для нескольких файлов в одном поле.

## Файл из памяти

Когда содержимое уже в переменной (сгенерированный CSV, изображение из БД) и не
хочется писать временный файл, используйте `UploadFile::fromString()` — данные
отправляются напрямую через `CURLStringFile`, без обращения к диску:

```php
use CloudCastle\Curl\UploadFile;

$csv = "id,name\n1,Ада\n2,Грейс\n";

Curl::request('https://api.example.com/import')
    ->withMultipart([], [
        'report' => UploadFile::fromString($csv, 'report.csv', 'text/csv'),
    ])
    ->post();
```

## Потоковая выгрузка большого файла

Когда тело запроса — это сам файл (не форма), используйте `withFile()`. Файл
читается потоком, целиком в память не загружается; поддерживаются докачка
(`withResumeFrom()`) и прогресс (`withProgress()`).

```php
Curl::request('https://storage.example.com/o/big.iso')
    ->withFile('/path/big.iso', 'application/octet-stream')
    ->put();
```

## Безопасность

- Путь к файлу проверяется на читаемость при сборке тела: недоступный файл или
  каталог вызывают `RequestException` ещё до обращения к сети.
- В предпросмотре тела и экспорте в команду `curl` показывается только имя файла,
  а не его содержимое — так секреты не утекают в логи и отладочный вывод.

## Жизненный цикл

```mermaid
flowchart TD
    A[withMultipart: поля + файлы] --> B{значение файла}
    B -->|строка-путь| C[CURLFile из пути]
    B -->|UploadFile::fromPath| D[CURLFile с MIME/именем]
    B -->|UploadFile::fromString| E[CURLStringFile из памяти]
    B -->|список| F[развернуть в имя_0, имя_1, …]
    C --> G[проверка читаемости]
    D --> G
    F --> G
    G -->|файл недоступен| H[RequestException]
    G -->|ок| I[CURLOPT_POSTFIELDS: multipart/form-data]
    E --> I
    I --> J[cURL задаёт границу и Content-Type]
```

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Потоковая выгрузка файла | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | поровну: 4 |
| multipart/form-data | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | поровну: 5 |
| Прогресс передачи | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | поровну: 5 |
| Управление Expect: 100-continue | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | поровну: 2 |
| **Всего** | **4/4** | **4/4** | 3/4 | 1/4 | 0/4 | 3/4 | 1/4 | 4/4 | поровну: 2 |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Uploads.md) · [🇩🇪 Deutsch](../de/Feature-Uploads.md) · [🇫🇷 Français](../fr/Feature-Uploads.md) · [🇪🇸 Español](../es/Feature-Uploads.md) · [🇮🇹 Italiano](../it/Feature-Uploads.md)
