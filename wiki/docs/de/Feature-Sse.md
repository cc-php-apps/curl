[🇷🇺 Русский](../ru/Feature-Sse.md) · [🇬🇧 English](../en/Feature-Sse.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Sse.md) · [🇪🇸 Español](../es/Feature-Sse.md) · [🇮🇹 Italiano](../it/Feature-Sse.md)

# Server-Sent Events

## Wozu

Streaming-APIs (Benachrichtigungen, LLM-Antworten, Kurse) liefern Ereignisse als `text/event-stream`. `EventSource` zerlegt den Strom nach der WHATWG-Spezifikation beim Eintreffen, ohne den Body zu puffern, übergibt jedes Ereignis an einen Callback und verbindet sich mit `Last-Event-ID` und der Pause aus dem Feld `retry` neu.

## Verwendung

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\EventSource\EventSource;
use CloudCastle\Curl\EventSource\ServerSentEvent;

(new EventSource(Client::create(), maxReconnects: 5))->listen(
    'https://api.example.com/stream',
    static function (ServerSentEvent $event): void {
        echo $event->type(), ': ', $event->data(), PHP_EOL;
    },
);
```

## Lebenszyklus

```mermaid
stateDiagram-v2
    [*] --> Connecting
    Connecting --> Receiving: 200 text/event-stream
    Receiving --> Receiving: line → parse field
    Receiving --> Event: empty line
    Event --> Receiving: onEvent
    Receiving --> Waiting: connection lost
    Waiting --> Connecting: retry + Last-Event-ID
    Waiting --> [*]: maxReconnects exceeded
```

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Server-Sent Events | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| **Gesamt** | **1/1** | 0/1 | **1/1** | 0/1 | 0/1 | 0/1 | 0/1 | 0/1 | Gleichstand: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Sse.md) · [🇬🇧 English](../en/Feature-Sse.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Sse.md) · [🇪🇸 Español](../es/Feature-Sse.md) · [🇮🇹 Italiano](../it/Feature-Sse.md)
