[🇷🇺 Русский](../ru/Feature-Har.md) · [🇬🇧 English](../en/Feature-Har.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Har.md) · [🇪🇸 Español](../es/Feature-Har.md) · [🇮🇹 Italiano](../it/Feature-Har.md)

# HAR: Export und Wiedergabe

## Wozu

HAR ist das Standardformat für HTTP-Protokolle, das Browser-DevTools und Analysewerkzeuge verstehen. `HarExporter` speichert den Anfrageverlauf als HAR 1.2 mit maskierten Geheimnissen — für Fehlersuche und Fehlerberichte. `HarHandler` spielt aufgezeichnete Antworten statt des Netzwerks ab: deterministische Tests und Offline-Arbeit.

## Verwendung

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Har\HarExporter;
use CloudCastle\Curl\Har\HarHandler;
use CloudCastle\Curl\Middleware\HistoryMiddleware;

$history = new HistoryMiddleware();
$client = Client::create(null, $history);
$client->request('https://api.example.com/users')->get();
file_put_contents('session.har', (new HarExporter())->export($history));

// Later, in tests: the same responses without the network.
$replay = Client::create()->withHandler(HarHandler::fromFile('session.har'));
$replay->request('https://api.example.com/users')->get();
```

## Lebenszyklus

```mermaid
flowchart LR
    A[HistoryMiddleware] --> B[HarExporter: HAR 1.2 + redaction]
    B --> C[session.har]
    C --> D[HarHandler::fromFile]
    D --> E{METHOD URL recorded?}
    E -->|yes| F[recorded Response]
    E -->|no| G[RequestException]
```

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HAR replay | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| HAR export | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| **Gesamt** | **2/2** | 0/2 | 1/2 | 0/2 | 0/2 | 0/2 | 0/2 | 0/2 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Har.md) · [🇬🇧 English](../en/Feature-Har.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Har.md) · [🇪🇸 Español](../es/Feature-Har.md) · [🇮🇹 Italiano](../it/Feature-Har.md)
