[🇷🇺 Русский](../ru/Feature-Har.md) · [🇬🇧 English](../en/Feature-Har.md) · [🇩🇪 Deutsch](../de/Feature-Har.md) · [🇫🇷 Français](../fr/Feature-Har.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Har.md)

# HAR: exportación y reproducción

## Por qué

HAR es el formato estándar de registro HTTP que entienden las DevTools de los navegadores y los analizadores. `HarExporter` guarda el historial de peticiones como HAR 1.2 con los secretos enmascarados, para depuración e informes de errores. `HarHandler` reproduce las respuestas grabadas en lugar de la red: pruebas deterministas y trabajo sin conexión.

## Cómo usarlo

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

## Ciclo de vida

```mermaid
flowchart LR
    A[HistoryMiddleware] --> B[HarExporter: HAR 1.2 + redaction]
    B --> C[session.har]
    C --> D[HarHandler::fromFile]
    D --> E{METHOD URL recorded?}
    E -->|yes| F[recorded Response]
    E -->|no| G[RequestException]
```

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HAR replay | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| HAR export | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| **Total** | **2/2** | 0/2 | 1/2 | 0/2 | 0/2 | 0/2 | 0/2 | 0/2 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Har.md) · [🇬🇧 English](../en/Feature-Har.md) · [🇩🇪 Deutsch](../de/Feature-Har.md) · [🇫🇷 Français](../fr/Feature-Har.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Har.md)
