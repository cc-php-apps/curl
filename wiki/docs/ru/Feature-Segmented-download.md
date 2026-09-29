**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Segmented-download.md) · [🇩🇪 Deutsch](../de/Feature-Segmented-download.md) · [🇫🇷 Français](../fr/Feature-Segmented-download.md) · [🇪🇸 Español](../es/Feature-Segmented-download.md) · [🇮🇹 Italiano](../it/Feature-Segmented-download.md)

# Сегментная параллельная загрузка

## Зачем

Большие файлы с серверов, ограничивающих скорость одного соединения, быстрее качать частями. `SegmentedDownload` узнаёт размер запросом HEAD, делит файл на диапазоны `Range` и скачивает их параллельно через пул, записывая каждый фрагмент на своё место. Если сервер не поддерживает диапазоны, выполняется обычная потоковая загрузка.

## Как использовать

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\SegmentedDownload;

$bytes = (new SegmentedDownload(Client::create(), segments: 8))
    ->download('https://mirror.example.com/distro.iso', '/tmp/distro.iso');
```

## Жизненный цикл

```mermaid
flowchart TD
    A[HEAD] --> B{Accept-Ranges: bytes и размер ≥ сегментов?}
    B -->|нет| C[обычная потоковая загрузка]
    B -->|да| D[деление на N диапазонов]
    D --> E[пул: GET Range параллельно]
    E --> F[запись фрагмента по смещению]
    F --> G{все сегменты успешны?}
    G -->|да| H[размер файла]
    G -->|нет| I[CurlException с причиной]
```

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Сегментная параллельная загрузка | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | поровну: 2 |
| Докачка (Range) | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | поровну: 2 |
| **Всего** | **2/2** | 0/2 | 0/2 | 0/2 | 0/2 | **2/2** | 0/2 | 1/2 | поровну: 2 |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Segmented-download.md) · [🇩🇪 Deutsch](../de/Feature-Segmented-download.md) · [🇫🇷 Français](../fr/Feature-Segmented-download.md) · [🇪🇸 Español](../es/Feature-Segmented-download.md) · [🇮🇹 Italiano](../it/Feature-Segmented-download.md)
