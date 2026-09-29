[🇷🇺 Русский](../ru/Feature-Sse.md) · [🇬🇧 English](../en/Feature-Sse.md) · [🇩🇪 Deutsch](../de/Feature-Sse.md) · [🇫🇷 Français](../fr/Feature-Sse.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Sse.md)

# Server-Sent Events

## Por qué

Las API de streaming (notificaciones, respuestas de LLM, cotizaciones) envían eventos como `text/event-stream`. `EventSource` analiza el flujo según la especificación WHATWG a medida que llega, sin almacenar el cuerpo, entrega cada evento a un callback y se reconecta con `Last-Event-ID` y la pausa del campo `retry`.

## Cómo usarlo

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

## Ciclo de vida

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

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Server-Sent Events | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| **Total** | **1/1** | 0/1 | **1/1** | 0/1 | 0/1 | 0/1 | 0/1 | 0/1 | empate: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Sse.md) · [🇬🇧 English](../en/Feature-Sse.md) · [🇩🇪 Deutsch](../de/Feature-Sse.md) · [🇫🇷 Français](../fr/Feature-Sse.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Sse.md)
