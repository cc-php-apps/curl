[🇷🇺 Русский](../ru/Feature-Pool.md) · [🇬🇧 English](../en/Feature-Pool.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Pool.md) · [🇪🇸 Español](../es/Feature-Pool.md) · [🇮🇹 Italiano](../it/Feature-Pool.md)

# Paralleler Pool

Der Pool führt unabhängige Anfragen gleichzeitig auf Basis von `curl_multi` aus,
hält dabei aber höchstens `concurrency` aktive Übertragungen gleichzeitig. Ein Slot
wird sofort nach Abschluss einer Anfrage frei und unmittelbar mit der nächsten aus
der Warteschlange belegt — so wird maximaler Durchsatz ohne eine Lawine
gleichzeitiger Verbindungen erreicht. Der Ausfall einer Anfrage bricht die übrigen
nicht ab: Das Ergebnis jeder Anfrage ist unabhängig (`PoolResult`).

Jede Anfrage durchläuft vor dem Hinzufügen den [SSRF-Schutz](Feature-Ssrf.md).
Die Warteschlange wird durch den Aufruf von `send()` verbraucht — danach ist der
Pool für einen neuen Satz von Anfragen bereit.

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
        echo $key, ' — Fehler: ', $result->error()?->getMessage(), PHP_EOL;
    }
}
```

## Lebenszyklus

```mermaid
flowchart TD
    A[add/addRequest: Warteschlange] --> B[send / stream]
    B --> C[curl_multi_init + Empfang von Server Push, falls aktiviert]
    C --> D[fill: freie Slots belegen ≤ concurrency]
    D --> E{aktive Übertragungen vorhanden?}
    E -->|ja| F[curl_multi_exec + select]
    F --> G[info_read: abgeschlossene]
    G --> H[complete: PoolResult zusammenstellen]
    H --> J[Ergebnis per Generator ausgeben]
    J --> D
    E -->|nein| I[Handles freigeben, beenden]
```

## Nebenläufigkeitsfenster

Die Anzahl gleichzeitiger Übertragungen überschreitet `concurrency` nie, unabhängig
von der Größe der Warteschlange. Das schützt sowohl den Client als auch den Server
vor Überlastung; der Wert wird an den Durchsatz und die Limits der Gegenseite
angepasst.

## Ergebnisse nach Verfügbarkeit

`stream()` ist ein Generator, der Paare „Schlüssel → `PoolResult`“ in der
Reihenfolge ihres Abschlusses liefert, ohne alle Antworten im Speicher
anzusammeln; `send()` sammelt sie in einem Array. Ein vorzeitiges Verlassen der
Schleife gibt nicht abgeschlossene Handles korrekt frei.

## HTTP/2 Server Push

`acceptServerPush()` aktiviert Multiplexing und den Empfang von Ressourcen, die
der Server selbstständig pusht: Jede empfangene Ressource wird als eigenes
Ergebnis mit dem Schlüssel `push:<URL>` ausgegeben. Details — [HTTP/2 Server Push](Feature-Server-push.md).

## Einbindung in eine Event Loop

`tick()` führt einen nicht blockierenden Übertragungsschritt aus — es überträgt
bereits verfügbare Daten und gibt sofort die Ergebnisse zurück, die in diesem
Schritt abgeschlossen wurden. So arbeitet der Pool innerhalb jeder beliebigen
Event Loop (ReactPHP, Revolt/Amp, Swoole-Timer) ohne Blockierung; `isIdle()`
meldet, dass die Warteschlange leer und der Durchlauf beendet ist. Während ein
nicht blockierender Durchlauf läuft, ist ein blockierendes `send()`/`stream()`
untersagt (`LogicException`).

```php
$loop->addPeriodicTimer(0.001, function () use ($pool): void {
    foreach ($pool->tick() as $key => $result) {
        handle($key, $result);
    }
});
```

```mermaid
flowchart LR
    A[tick] --> B{Durchlauf aktiv?}
    B -->|nein| C[Warteschlange übernehmen, fill]
    B -->|ja| D[curl_multi_exec + select 0 s]
    C --> D
    D --> E[abgeschlossene → PoolResult, fill]
    E --> F{Übertragungen übrig?}
    F -->|ja| G[fertige Ergebnisse zurückgeben]
    F -->|nein| H[Multi-Handle schließen, isIdle = true]
    H --> G
```

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Concurrent requests (curl_multi) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | Gleichstand: 7 |
| Concurrency window | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | Gleichstand: 4 |
| Pool results as they complete | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | Gleichstand: 5 |
| Promises / async API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | Gleichstand: 4 |
| HTTP/2 server push | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 3 |
| Non-blocking tick for event loops | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 3 |
| **Gesamt** | **6/6** | 5/6 | **6/6** | 3/6 | 2/6 | 3/6 | 1/6 | 2/6 | Gleichstand: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Pool.md) · [🇬🇧 English](../en/Feature-Pool.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Pool.md) · [🇪🇸 Español](../es/Feature-Pool.md) · [🇮🇹 Italiano](../it/Feature-Pool.md)
