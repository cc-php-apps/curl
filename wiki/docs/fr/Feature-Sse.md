[🇷🇺 Русский](../ru/Feature-Sse.md) · [🇬🇧 English](../en/Feature-Sse.md) · [🇩🇪 Deutsch](../de/Feature-Sse.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Sse.md) · [🇮🇹 Italiano](../it/Feature-Sse.md)

# Server-Sent Events

## Pourquoi

Les API de flux (notifications, réponses de LLM, cotations) diffusent des événements au format `text/event-stream`. `EventSource` analyse le flux selon la spécification WHATWG au fil de l'eau sans mettre le corps en mémoire, passe chaque événement à un callback et se reconnecte avec `Last-Event-ID` et le délai du champ `retry`.

## Utilisation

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

## Cycle de vie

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

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Server-Sent Events | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| **Total** | **1/1** | 0/1 | **1/1** | 0/1 | 0/1 | 0/1 | 0/1 | 0/1 | égalité : 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Sse.md) · [🇬🇧 English](../en/Feature-Sse.md) · [🇩🇪 Deutsch](../de/Feature-Sse.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Sse.md) · [🇮🇹 Italiano](../it/Feature-Sse.md)
