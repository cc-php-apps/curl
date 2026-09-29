**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Pool.md) · [🇩🇪 Deutsch](../de/Feature-Pool.md) · [🇫🇷 Français](../fr/Feature-Pool.md) · [🇪🇸 Español](../es/Feature-Pool.md) · [🇮🇹 Italiano](../it/Feature-Pool.md)

# Параллельный пул

Пул выполняет независимые запросы одновременно на базе `curl_multi`, но держит
не более `concurrency` активных обменов сразу. Слот освобождается мгновенно по
завершении очередного запроса и тут же занимается следующим из очереди — так
достигается максимальная пропускная способность без лавины одновременных
соединений. Сбой одного запроса не прерывает остальные: результат каждого
независим (`PoolResult`).

Каждый запрос перед добавлением проходит [защиту от SSRF](Feature-Ssrf.md).
Очередь потребляется вызовом `send()` — пул готов к новому набору запросов.

```php
use CloudCastle\Curl\Curl;

$pool = Curl::pool(concurrency: 20);

foreach ($urls as $key => $url) {
    $pool->add($key, Curl::request($url)->build());
}

foreach ($pool->send() as $key => $result) {
    if ($result->isFulfilled()) {
        echo $key, ': ', $result->responseOrThrow()->status(), PHP_EOL;
    } else {
        echo $key, ' — ошибка: ', $result->error()?->getMessage(), PHP_EOL;
    }
}
```

## Жизненный цикл

```mermaid
flowchart TD
    A[add/addRequest: очередь] --> B[send]
    B --> C[resetState: чистое состояние]
    C --> D[fill: занять свободные слоты ≤ concurrency]
    D --> E{есть активные обмены?}
    E -->|да| F[curl_multi_exec + select]
    F --> G[info_read: завершённые]
    G --> H[complete: собрать PoolResult]
    H --> D
    E -->|нет| I[вернуть карту ключ → PoolResult]
```

## Окно конкурентности

Число одновременных обменов никогда не превышает `concurrency`, независимо от
размера очереди. Это защищает и клиента, и сервер от перегрузки; значение
подбирается под пропускную способность и лимиты стороны-получателя.

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Параллельные запросы (curl_multi) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | поровну: 7 |
| Окно конкурентности | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | поровну: 4 |
| Результаты пула по мере готовности | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | поровну: 5 |
| Промисы / асинхронный API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | поровну: 4 |
| HTTP/2 server push | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | поровну: 2 |
| **Всего** | **5/5** | 4/5 | **5/5** | 2/5 | 2/5 | 3/5 | 1/5 | 1/5 | поровну: 2 |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Pool.md) · [🇩🇪 Deutsch](../de/Feature-Pool.md) · [🇫🇷 Français](../fr/Feature-Pool.md) · [🇪🇸 Español](../es/Feature-Pool.md) · [🇮🇹 Italiano](../it/Feature-Pool.md)
