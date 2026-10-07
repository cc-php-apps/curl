[🇷🇺 Русский](../ru/Feature-Pool.md) · [🇬🇧 English](../en/Feature-Pool.md) · [🇩🇪 Deutsch](../de/Feature-Pool.md) · [🇫🇷 Français](../fr/Feature-Pool.md) · [🇪🇸 Español](../es/Feature-Pool.md) · **🇮🇹 Italiano**

# Pool parallelo

Il pool esegue richieste indipendenti in contemporanea basandosi su `curl_multi`, ma
mantiene al massimo `concurrency` scambi attivi alla volta. Uno slot si libera
immediatamente al completamento di una richiesta e viene subito occupato dalla
successiva in coda: in questo modo si ottiene il massimo throughput senza una
valanga di connessioni simultanee. Il fallimento di una richiesta non interrompe le
altre: il risultato di ciascuna è indipendente (`PoolResult`).

Prima di essere aggiunta, ogni richiesta passa attraverso la [protezione SSRF](Feature-Ssrf.md).
La coda viene consumata dalla chiamata `send()`: il pool è quindi pronto per un nuovo insieme di richieste.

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
        echo $key, ' — errore: ', $result->error()?->getMessage(), PHP_EOL;
    }
}
```

## Ciclo di vita

```mermaid
flowchart TD
    A[add/addRequest: coda] --> B[send / stream]
    B --> C[curl_multi_init + ricezione server push, se abilitata]
    C --> D[fill: occupare gli slot liberi ≤ concurrency]
    D --> E{ci sono scambi attivi?}
    E -->|sì| F[curl_multi_exec + select]
    F --> G[info_read: completati]
    G --> H[complete: costruire PoolResult]
    H --> J[restituire il risultato tramite generatore]
    J --> D
    E -->|no| I[liberare gli handle, terminare]
```

## Finestra di concorrenza

Il numero di scambi simultanei non supera mai `concurrency`, indipendentemente
dalla dimensione della coda. Ciò protegge sia il client sia il server dal
sovraccarico; il valore va scelto in base alla capacità di banda e ai limiti del
destinatario.

## Risultati man mano che sono pronti

`stream()` è un generatore che restituisce coppie «chiave → `PoolResult`» nell'ordine
di completamento, senza accumulare tutte le risposte in memoria; `send()` le raccoglie
in un array. L'uscita anticipata dal ciclo libera correttamente gli handle non completati.

## HTTP/2 server push

`acceptServerPush()` abilita il multiplexing e la ricezione delle risorse che il
server invia di propria iniziativa: ogni risorsa accettata viene restituita come
risultato separato con chiave `push:<URL>`. Dettagli in [HTTP/2 server push](Feature-Server-push.md).

## Integrazione in un event loop

`tick()` esegue un singolo passo non bloccante dello scambio: trasferisce i dati già
disponibili e restituisce subito i risultati completati in quel passo. In questo modo
il pool funziona all'interno di qualsiasi ciclo di eventi (ReactPHP, Revolt/Amp, timer
Swoole) senza bloccare; `isIdle()` indica che la coda è vuota e l'esecuzione è
terminata. Durante un'esecuzione non bloccante, le chiamate bloccanti `send()`/`stream()`
sono vietate (`LogicException`).

```php
$loop->addPeriodicTimer(0.001, function () use ($pool): void {
    foreach ($pool->tick() as $key => $result) {
        handle($key, $result);
    }
});
```

```mermaid
flowchart LR
    A[tick] --> B{esecuzione in corso?}
    B -->|no| C[prelevare la coda, fill]
    B -->|sì| D[curl_multi_exec + select 0 s]
    C --> D
    D --> E[completati → PoolResult, fill]
    E --> F{restano scambi?}
    F -->|sì| G[restituire i risultati pronti]
    F -->|no| H[chiudere il multi-handle, isIdle = true]
    H --> G
```

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Concurrent requests (curl_multi) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | pari: 7 |
| Concurrency window | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | pari: 4 |
| Pool results as they complete | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | pari: 5 |
| Promises / async API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | pari: 4 |
| HTTP/2 server push | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | pari: 3 |
| Non-blocking tick for event loops | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 3 |
| **Totale** | **6/6** | 5/6 | **6/6** | 3/6 | 2/6 | 3/6 | 1/6 | 2/6 | pari: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Pool.md) · [🇬🇧 English](../en/Feature-Pool.md) · [🇩🇪 Deutsch](../de/Feature-Pool.md) · [🇫🇷 Français](../fr/Feature-Pool.md) · [🇪🇸 Español](../es/Feature-Pool.md) · **🇮🇹 Italiano**
