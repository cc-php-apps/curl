[🇷🇺 Русский](../ru/Feature-Har.md) · [🇬🇧 English](../en/Feature-Har.md) · [🇩🇪 Deutsch](../de/Feature-Har.md) · [🇫🇷 Français](../fr/Feature-Har.md) · [🇪🇸 Español](../es/Feature-Har.md) · **🇮🇹 Italiano**

# HAR: esportazione e riproduzione

## Perché

HAR è il formato standard dei log HTTP compreso dagli strumenti DevTools dei browser e dagli analizzatori. `HarExporter` salva la cronologia delle richieste in HAR 1.2 con i segreti mascherati, per il debug e le segnalazioni di bug. `HarHandler` riproduce le risposte registrate al posto della rete: test deterministici e lavoro offline.

## Come usarlo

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

## Ciclo di vita

```mermaid
flowchart LR
    A[HistoryMiddleware] --> B[HarExporter: HAR 1.2 + redaction]
    B --> C[session.har]
    C --> D[HarHandler::fromFile]
    D --> E{METHOD URL recorded?}
    E -->|yes| F[recorded Response]
    E -->|no| G[RequestException]
```

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HAR replay | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| HAR export | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| **Totale** | **2/2** | 0/2 | 1/2 | 0/2 | 0/2 | 0/2 | 0/2 | 0/2 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Har.md) · [🇬🇧 English](../en/Feature-Har.md) · [🇩🇪 Deutsch](../de/Feature-Har.md) · [🇫🇷 Français](../fr/Feature-Har.md) · [🇪🇸 Español](../es/Feature-Har.md) · **🇮🇹 Italiano**
