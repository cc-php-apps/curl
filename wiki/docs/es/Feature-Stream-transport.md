[🇷🇺 Русский](../ru/Feature-Stream-transport.md) · [🇬🇧 English](../en/Feature-Stream-transport.md) · [🇩🇪 Deutsch](../de/Feature-Stream-transport.md) · [🇫🇷 Français](../fr/Feature-Stream-transport.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Stream-transport.md)

# Transporte sin ext-curl

## Por qué

Algunos alojamientos desactivan la extensión cURL. `StreamHandler` realiza las mismas peticiones mediante el wrapper de flujos de PHP (`http://`, `https://`) con la misma API, TLS estricto, proxies, Basic/Bearer, límite de tamaño, progreso y escritura en streaming. Las funciones que el wrapper no puede hacer de forma segura (SOCKS, Digest, NTLM) se rechazan explícitamente en lugar de ejecutarse en silencio de forma insegura.

## Cómo usarlo

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Stream\StreamHandler;

$client = Client::create()->withHandler(new StreamHandler());

$client->request('https://api.example.com/report.csv')
    ->withSink('/tmp/report.csv')
    ->withMaxResponseSize(50 * 1024 * 1024)
    ->get();
```

## Ciclo de vida

```mermaid
flowchart TD
    A[Request] --> B[StreamContextFactory: method, headers, body, TLS, proxy, auth]
    B -->|SOCKS/Digest/NTLM| X[RequestException]
    B --> C[fopen with stream context]
    C -->|failure| D[NetworkException with redaction]
    C --> E[response headers from wrapper_data]
    E --> F[read in chunks: limit, progress, sink]
    F -->|timeout| G[TimeoutException]
    F --> H[Response + Timing]
```

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Transport without ext-curl | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | empate: 5 |
| **Total** | **1/1** | **1/1** | **1/1** | **1/1** | 0/1 | 0/1 | **1/1** | 0/1 | empate: 5 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Stream-transport.md) · [🇬🇧 English](../en/Feature-Stream-transport.md) · [🇩🇪 Deutsch](../de/Feature-Stream-transport.md) · [🇫🇷 Français](../fr/Feature-Stream-transport.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Stream-transport.md)
