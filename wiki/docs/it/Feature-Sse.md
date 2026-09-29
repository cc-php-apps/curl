[🇷🇺 Русский](../ru/Feature-Sse.md) · [🇬🇧 English](../en/Feature-Sse.md) · [🇩🇪 Deutsch](../de/Feature-Sse.md) · [🇫🇷 Français](../fr/Feature-Sse.md) · [🇪🇸 Español](../es/Feature-Sse.md) · **🇮🇹 Italiano**

# Server-Sent Events

## Perché

Le API in streaming (notifiche, risposte LLM, quotazioni) inviano eventi come `text/event-stream`. `EventSource` analizza il flusso secondo la specifica WHATWG man mano che arriva, senza bufferizzare il corpo, passa ogni evento a una callback e si riconnette con `Last-Event-ID` e la pausa del campo `retry`.

## Come usarlo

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

## Ciclo di vita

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

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Server-Sent Events | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| **Totale** | **1/1** | 0/1 | **1/1** | 0/1 | 0/1 | 0/1 | 0/1 | 0/1 | pari: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Sse.md) · [🇬🇧 English](../en/Feature-Sse.md) · [🇩🇪 Deutsch](../de/Feature-Sse.md) · [🇫🇷 Français](../fr/Feature-Sse.md) · [🇪🇸 Español](../es/Feature-Sse.md) · **🇮🇹 Italiano**
