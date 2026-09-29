[🇷🇺 Русский](../ru/Feature-Logging.md) · [🇬🇧 English](../en/Feature-Logging.md) · [🇩🇪 Deutsch](../de/Feature-Logging.md) · [🇫🇷 Français](../fr/Feature-Logging.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Logging.md)

# Registro PSR-3

## Por qué

`LogMiddleware` escribe cada intercambio en cualquier logger PSR-3: método, dirección, estado, duración y error. Las contraseñas en URL y los parámetros secretos se enmascaran antes de escribir, así que los registros pueden enviarse con seguridad a sistemas externos. Los niveles de éxito y error son configurables.

## Cómo usarlo

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\LogMiddleware;
use Psr\Log\LogLevel;

$client = Client::create(null, new LogMiddleware($logger, successLevel: LogLevel::DEBUG));

// info: HTTP GET https://user:***@api.example.com/?token=*** → 200 …
$client->request('https://user:secret@api.example.com/?token=abc')->get();
```

## Ciclo de vida

```mermaid
flowchart LR
    A[Request] --> B[start timer]
    B --> C[next middleware]
    C -->|response| D[redact URL]
    C -->|exception| E[redact URL and error text]
    D --> F[logger->log successLevel]
    E --> G[logger->log errorLevel + rethrow]
```

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| PSR-3 logging | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | empate: 4 |
| Secret redaction in logs and errors | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Timings (DNS/TLS/TTFB) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | empate: 4 |
| **Total** | **3/3** | 2/3 | 2/3 | 1/3 | 0/3 | 1/3 | 0/3 | 1/3 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Logging.md) · [🇬🇧 English](../en/Feature-Logging.md) · [🇩🇪 Deutsch](../de/Feature-Logging.md) · [🇫🇷 Français](../fr/Feature-Logging.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Logging.md)
