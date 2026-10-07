[🇷🇺 Русский](../ru/Feature-Har.md) · [🇬🇧 English](../en/Feature-Har.md) · [🇩🇪 Deutsch](../de/Feature-Har.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Har.md) · [🇮🇹 Italiano](../it/Feature-Har.md)

# HAR : export et rejeu

## Pourquoi

HAR est le format standard de journal HTTP compris par les DevTools des navigateurs et les analyseurs. `HarExporter` enregistre l'historique des requêtes en HAR 1.2 avec masquage des secrets — pour le débogage et les rapports de bugs. `HarHandler` rejoue les réponses enregistrées à la place du réseau : tests déterministes et travail hors ligne.

## Utilisation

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

## Cycle de vie

```mermaid
flowchart LR
    A[HistoryMiddleware] --> B[HarExporter: HAR 1.2 + redaction]
    B --> C[session.har]
    C --> D[HarHandler::fromFile]
    D --> E{METHOD URL recorded?}
    E -->|yes| F[recorded Response]
    E -->|no| G[RequestException]
```

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HAR replay | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| HAR export | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| **Total** | **2/2** | 0/2 | 1/2 | 0/2 | 0/2 | 0/2 | 0/2 | 0/2 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Har.md) · [🇬🇧 English](../en/Feature-Har.md) · [🇩🇪 Deutsch](../de/Feature-Har.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Har.md) · [🇮🇹 Italiano](../it/Feature-Har.md)
