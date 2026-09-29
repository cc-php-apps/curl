[🇷🇺 Русский](../ru/Feature-Pool.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Pool.md) · [🇫🇷 Français](../fr/Feature-Pool.md) · [🇪🇸 Español](../es/Feature-Pool.md) · [🇮🇹 Italiano](../it/Feature-Pool.md)

# Concurrent pool

The pool executes independent requests simultaneously on top of `curl_multi`, but keeps
no more than `concurrency` active exchanges at once. A slot is freed immediately when
a request completes and is instantly taken by the next one from the queue — this
achieves maximum throughput without an avalanche of simultaneous
connections. A failure of one request does not interrupt the others: each result is
independent (`PoolResult`).

Every request passes [SSRF protection](Feature-Ssrf.md) before it is added.
The queue is consumed by calling `send()` — the pool is then ready for a new set of requests.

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
        echo $key, ' — error: ', $result->error()?->getMessage(), PHP_EOL;
    }
}
```

## Lifecycle

```mermaid
flowchart TD
    A[add/addRequest: queue] --> B[send / stream]
    B --> C[curl_multi_init + server push acceptance, if enabled]
    C --> D[fill: take free slots ≤ concurrency]
    D --> E{any active exchanges?}
    E -->|yes| F[curl_multi_exec + select]
    F --> G[info_read: completed]
    G --> H[complete: build PoolResult]
    H --> J[yield the result from the generator]
    J --> D
    E -->|no| I[release handles, finish]
```

## Concurrency window

The number of simultaneous exchanges never exceeds `concurrency`, regardless of
the queue size. This protects both the client and the server from overload; the value
is chosen to match the throughput and limits of the receiving side.

## Results as they complete

`stream()` is a generator that yields "key → `PoolResult`" pairs in order of
completion, without accumulating all responses in memory; `send()` collects them into an array.
Breaking out of the loop early correctly releases the unfinished handles.

## HTTP/2 server push

`acceptServerPush()` enables multiplexing and accepting resources that
the server pushes on its own: every accepted resource is yielded as a separate result
keyed `push:<URL>`. More in [HTTP/2 server push](Feature-Server-push.md).

## Event loop integration

`tick()` performs one non-blocking exchange step — it transfers the data that is already available and
immediately returns the results completed during this step. This way the pool runs inside
any event loop (ReactPHP, Revolt/Amp, Swoole timers) without blocking;
`isIdle()` reports that the queue is empty and the run is finished. While a
non-blocking run is in progress, the blocking `send()`/`stream()` are forbidden (`LogicException`).

```php
$loop->addPeriodicTimer(0.001, function () use ($pool): void {
    foreach ($pool->tick() as $key => $result) {
        handle($key, $result);
    }
});
```

```mermaid
flowchart LR
    A[tick] --> B{run in progress?}
    B -->|no| C[take the queue, fill]
    B -->|yes| D[curl_multi_exec + select 0 s]
    C --> D
    D --> E[completed → PoolResult, fill]
    E --> F{exchanges left?}
    F -->|yes| G[return completed results]
    F -->|no| H[close the multi handle, isIdle = true]
    H --> G
```

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Concurrent requests (curl_multi) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | tie: 7 |
| Concurrency window | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | tie: 4 |
| Pool results as they complete | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | tie: 5 |
| Promises / async API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | tie: 4 |
| HTTP/2 server push | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | tie: 3 |
| Non-blocking tick for event loops | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 3 |
| **Total** | **6/6** | 5/6 | **6/6** | 3/6 | 2/6 | 3/6 | 1/6 | 2/6 | tie: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Pool.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Pool.md) · [🇫🇷 Français](../fr/Feature-Pool.md) · [🇪🇸 Español](../es/Feature-Pool.md) · [🇮🇹 Italiano](../it/Feature-Pool.md)
