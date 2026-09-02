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

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Pool.md) · [🇩🇪 Deutsch](../de/Feature-Pool.md) · [🇫🇷 Français](../fr/Feature-Pool.md) · [🇪🇸 Español](../es/Feature-Pool.md) · [🇮🇹 Italiano](../it/Feature-Pool.md)
