[🇷🇺 Русский](../ru/Feature-Logging.md) · [🇬🇧 English](../en/Feature-Logging.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Logging.md) · [🇪🇸 Español](../es/Feature-Logging.md) · [🇮🇹 Italiano](../it/Feature-Logging.md)

# PSR-3-Protokollierung

## Wozu

`LogMiddleware` schreibt jeden Austausch in einen beliebigen PSR-3-Logger: Methode, Adresse, Status, Dauer und Fehler. Passwörter in URLs und geheime Parameter werden vor dem Schreiben maskiert, sodass Logs gefahrlos an externe Systeme gehen können. Die Stufen für Erfolg und Fehler sind konfigurierbar.

## Verwendung

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\LogMiddleware;
use Psr\Log\LogLevel;

$client = Client::create(null, new LogMiddleware($logger, successLevel: LogLevel::DEBUG));

// info: HTTP GET https://user:***@api.example.com/?token=*** → 200 …
$client->request('https://user:secret@api.example.com/?token=abc')->get();
```

## Lebenszyklus

```mermaid
flowchart LR
    A[Request] --> B[start timer]
    B --> C[next middleware]
    C -->|response| D[redact URL]
    C -->|exception| E[redact URL and error text]
    D --> F[logger->log successLevel]
    E --> G[logger->log errorLevel + rethrow]
```

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| PSR-3 logging | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 4 |
| Secret redaction in logs and errors | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Timings (DNS/TLS/TTFB) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 4 |
| **Gesamt** | **3/3** | 2/3 | 2/3 | 1/3 | 0/3 | 1/3 | 0/3 | 1/3 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Logging.md) · [🇬🇧 English](../en/Feature-Logging.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Logging.md) · [🇪🇸 Español](../es/Feature-Logging.md) · [🇮🇹 Italiano](../it/Feature-Logging.md)
