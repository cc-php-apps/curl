[🇷🇺 Русский](../ru/Feature-Logging.md) · [🇬🇧 English](../en/Feature-Logging.md) · [🇩🇪 Deutsch](../de/Feature-Logging.md) · [🇫🇷 Français](../fr/Feature-Logging.md) · [🇪🇸 Español](../es/Feature-Logging.md) · **🇮🇹 Italiano**

# Logging PSR-3

## Perché

`LogMiddleware` scrive ogni scambio in qualsiasi logger PSR-3: metodo, indirizzo, stato, durata ed errore. Le password negli URL e i parametri segreti vengono mascherati prima della scrittura, quindi i log possono essere inviati in sicurezza a sistemi esterni. I livelli di successo ed errore sono configurabili.

## Come usarlo

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\LogMiddleware;
use Psr\Log\LogLevel;

$client = Client::create(null, new LogMiddleware($logger, successLevel: LogLevel::DEBUG));

// info: HTTP GET https://user:***@api.example.com/?token=*** → 200 …
$client->request('https://user:secret@api.example.com/?token=abc')->get();
```

## Ciclo di vita

```mermaid
flowchart LR
    A[Request] --> B[start timer]
    B --> C[next middleware]
    C -->|response| D[redact URL]
    C -->|exception| E[redact URL and error text]
    D --> F[logger->log successLevel]
    E --> G[logger->log errorLevel + rethrow]
```

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| PSR-3 logging | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | pari: 4 |
| Secret redaction in logs and errors | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Timings (DNS/TLS/TTFB) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | pari: 4 |
| **Totale** | **3/3** | 2/3 | 2/3 | 1/3 | 0/3 | 1/3 | 0/3 | 1/3 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Logging.md) · [🇬🇧 English](../en/Feature-Logging.md) · [🇩🇪 Deutsch](../de/Feature-Logging.md) · [🇫🇷 Français](../fr/Feature-Logging.md) · [🇪🇸 Español](../es/Feature-Logging.md) · **🇮🇹 Italiano**
