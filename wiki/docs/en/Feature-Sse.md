[🇷🇺 Русский](../ru/Feature-Sse.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Sse.md) · [🇫🇷 Français](../fr/Feature-Sse.md) · [🇪🇸 Español](../es/Feature-Sse.md) · [🇮🇹 Italiano](../it/Feature-Sse.md)

# Server-Sent Events

## Why

Streaming APIs (notifications, LLM responses, quotes) deliver events as `text/event-stream`. `EventSource` parses the stream per the WHATWG specification as it arrives without buffering the body, passes each event to a callback and reconnects with `Last-Event-ID` and the delay from the `retry` field.

## How to use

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

## Lifecycle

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

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Server-Sent Events | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| **Total** | **1/1** | 0/1 | **1/1** | 0/1 | 0/1 | 0/1 | 0/1 | 0/1 | tie: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Sse.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Sse.md) · [🇫🇷 Français](../fr/Feature-Sse.md) · [🇪🇸 Español](../es/Feature-Sse.md) · [🇮🇹 Italiano](../it/Feature-Sse.md)
