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
    A[add/addRequest: очередь] --> B[send / stream]
    B --> C[curl_multi_init + приём server push, если включён]
    C --> D[fill: занять свободные слоты ≤ concurrency]
    D --> E{есть активные обмены?}
    E -->|да| F[curl_multi_exec + select]
    F --> G[info_read: завершённые]
    G --> H[complete: собрать PoolResult]
    H --> J[выдать результат генератором]
    J --> D
    E -->|нет| I[освободить дескрипторы, завершить]
```

## Окно конкурентности

Число одновременных обменов никогда не превышает `concurrency`, независимо от
размера очереди. Это защищает и клиента, и сервер от перегрузки; значение
подбирается под пропускную способность и лимиты стороны-получателя.

## Результаты по мере готовности

`stream()` — генератор, отдающий пары «ключ → `PoolResult`» в порядке
завершения, не накапливая все ответы в памяти; `send()` собирает их в массив.
Досрочный выход из цикла корректно освобождает незавершённые дескрипторы.

## HTTP/2 server push

`acceptServerPush()` включает мультиплексирование и приём ресурсов, которые
сервер проталкивает сам: каждый принятый ресурс выдаётся отдельным результатом
с ключом `push:<URL>`. Подробнее — [HTTP/2 server push](Feature-Server-push.md).

## Встраивание в event loop

`tick()` делает один неблокирующий шаг обмена — передаёт уже готовые данные и
сразу возвращает результаты, завершившиеся на этом шаге. Так пул работает внутри
любого цикла событий (ReactPHP, Revolt/Amp, таймеры Swoole) без блокировки;
`isIdle()` сообщает, что очередь пуста и прогон завершён. Пока идёт
неблокирующий прогон, блокирующий `send()`/`stream()` запрещён (`LogicException`).

```php
$loop->addPeriodicTimer(0.001, function () use ($pool): void {
    foreach ($pool->tick() as $key => $result) {
        handle($key, $result);
    }
});
```

```mermaid
flowchart LR
    A[tick] --> B{прогон идёт?}
    B -->|нет| C[забрать очередь, fill]
    B -->|да| D[curl_multi_exec + select 0 с]
    C --> D
    D --> E[завершённые → PoolResult, fill]
    E --> F{обмены остались?}
    F -->|да| G[вернуть готовые результаты]
    F -->|нет| H[закрыть мульти-дескриптор, isIdle = true]
    H --> G
```

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Параллельные запросы (curl_multi) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | поровну: 7 |
| Окно конкурентности | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | поровну: 4 |
| Результаты пула по мере готовности | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | поровну: 5 |
| Промисы / асинхронный API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | поровну: 4 |
| HTTP/2 server push | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | поровну: 3 |
| Неблокирующий шаг для event loop | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | поровну: 3 |
| **Всего** | **6/6** | 5/6 | **6/6** | 3/6 | 2/6 | 3/6 | 1/6 | 2/6 | поровну: 2 |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Pool.md) · [🇩🇪 Deutsch](../de/Feature-Pool.md) · [🇫🇷 Français](../fr/Feature-Pool.md) · [🇪🇸 Español](../es/Feature-Pool.md) · [🇮🇹 Italiano](../it/Feature-Pool.md)
