[🇷🇺 Русский](../../README.md) · [🇬🇧 English](../en/README.md) · [🇩🇪 Deutsch](../de/README.md) · [🇫🇷 Français](../fr/README.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/README.md)

<p align="center">
  <img src="../../assets/banner.svg" alt="CloudCastle Curl" width="100%">
</p>

# CloudCastle Curl

> Production-ready PHP 8.1+ package (CloudCastle Curl).

> **Nota:** este README se mantiene en ruso y se actualiza durante el desarrollo.
> Para la versión actual y autorizada, consulte el [original en ruso](../../README.md).

## Comparación con alternativas

<!-- COMPARISON:START -->

Todas las tablas siguientes se **generan automáticamente** (`composer docs:build`) a partir de la comparación honesta `benchmarks/compare.php`: operaciones idénticas para cada biblioteca a través de una red real (servidor local), seguridad verificada con peticiones de ataque, métricas de calidad calculadas sobre el código fuente de los paquetes instalados.

_Entorno: PHP 8.1.34, libcurl 8.5.0, mejor de varias ejecuciones._

### 1. Funcionalidad

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Fluent request builder | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| PSR-18 client | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | empate: 5 |
| Promises / async API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | empate: 4 |
| Concurrent requests (curl_multi) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | empate: 7 |
| Concurrency window | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | empate: 4 |
| Pool results as they complete | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | empate: 5 |
| curl_share: shared DNS/TLS/connections | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 2 |
| Middleware / client decorators | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | empate: 4 |
| Before/after request hooks | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | ❌ | empate: 4 |
| Request retries | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | empate: 4 |
| Exponential backoff with jitter | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| Retry-After support | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| Redirects | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | empate: 6 |
| Redirect history | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | empate: 3 |
| Cookie jar (RFC 6265) | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ✅ | ✅ | empate: 5 |
| Persisting cookies to a file | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | empate: 3 |
| cookies.txt (Netscape) format | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | empate: 2 |
| Streaming download to a file | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | empate: 5 |
| Body chunk callback | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | empate: 4 |
| Streaming file upload | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | empate: 4 |
| multipart/form-data | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | empate: 5 |
| Resumable download (Range) | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | empate: 2 |
| Segmented parallel download | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | empate: 2 |
| Transfer progress | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | empate: 5 |
| Response size limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | empate: 2 |
| HTTP/2 | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | empate: 6 |
| HTTP/2 server push | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| HTTP/3 | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | **CloudCastle** |
| HTTP proxy | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | empate: 6 |
| SOCKS proxy | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | empate: 4 |
| Proxy exclusions (no_proxy) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 3 |
| Proxy rotation | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | empate: 2 |
| Request rate limiting | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | empate: 3 |
| mTLS (client certificate) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | empate: 4 |
| Public key pinning | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 2 |
| SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| Secret redaction in logs and errors | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Basic authentication | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | empate: 6 |
| Bearer token | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | empate: 3 |
| Digest authentication | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ❌ | ✅ | empate: 4 |
| NTLM authentication | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 3 |
| WSSE authentication | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | empate: 4 |
| URI templates (RFC 6570) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| IDN domains (punycode) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | empate: 4 |
| Per-URL option scoping | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| HTTP cache (RFC 9111) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| Server-Sent Events | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| HAR replay | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| HAR export | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Request history | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | empate: 4 |
| PSR-3 logging | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | empate: 4 |
| Timings (DNS/TLS/TTFB) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | empate: 4 |
| Mock handler for tests | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 3 |
| Export as a curl command | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| Transport without ext-curl | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | empate: 5 |
| gzip/deflate/br decoding | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | empate: 5 |
| JSON response decoding | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ✅ | ❌ | empate: 4 |
| XML response decoding | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | empate: 2 |
| YAML/NEON response decoding | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Exceptions on 4xx/5xx | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | empate: 4 |
| Raw cURL options | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | empate: 7 |
| DNS pinning (resolve) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 2 |
| IPv4/IPv6 selection | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 2 |
| Network interface binding | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 2 |
| **Total** | **65/65** | 36/65 | 47/65 | 17/65 | 5/65 | 28/65 | 18/65 | 29/65 | 🏆 **CloudCastle** |

### 2. Seguridad

| Propiedad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| TLS verification on by default | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | empate: 7 |
| SSRF blocked by default (test) | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Authorization dropped on host change (test) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | empate: 6 |
| URL password kept out of errors (test) | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | ✅ | ✅ | empate: 6 |
| CRLF header injection prevented (test) | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | empate: 5 |
| Response size limit by default | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| SSRF re-check on every hop | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| Secret redaction in logs and exports | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Public key pinning | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 2 |
| **Total** | **9/9** | 4/9 | 5/9 | 4/9 | 4/9 | 3/9 | 2/9 | 4/9 | 🏆 **CloudCastle** |

(prueba) — verificado con una petición de ataque en cada comparación.

### 2.1. Estándares de seguridad

| Estándar | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Vulnerability disclosure policy (SECURITY.md) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ❌ | empate: 5 |
| Packagist/FriendsOfPHP security advisories | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | empate: 7 |
| CWE-295: strict certificate validation | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | empate: 7 |
| CWE-918: SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| CWE-113: CRLF neutralization in headers | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | empate: 5 |
| CWE-532: no secrets in logs | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| CWE-400: resource consumption limits | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | empate: 2 |
| CWE-200: credentials not leaked to other hosts | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | empate: 6 |
| **Total** | **8/8** | 5/8 | 6/8 | 4/8 | 4/8 | 4/8 | 4/8 | 3/8 | 🏆 **CloudCastle** |

### 3. Rendimiento

| Escenario | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---|
| Sequential GET, 300 requests (best of 5), ms | **260.4** | 557.7 | 299.4 | 354.7 | 344.3 | 323.7 | 302.6 | 122.5 | 🏆 **CloudCastle** |
| POST JSON, 300 requests (best of 5), ms | **268.8** | 692.2 | 305 | 367 | 357.5 | 388.5 | 311.7 | 131.8 | 🏆 **CloudCastle** |
| 24 concurrent requests with 100 ms server delay, ms | **110.7** | 128.3 | 409.7 | 115.8 | 112.3 | 121.5 | 112.4 | 103.5 | 🏆 **CloudCastle** |
| Downloading a 16 MB file to disk, ms | **37** | 42.3 | 79.4 | 60.1 | 58.8 | 37.2 | 249.4 | 36.4 | 🏆 **CloudCastle** |

### 4. Memoria y fugas

| Escenario | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---|
| Peak memory while downloading 16 MB (isolated process), KB | **364** | 743 | 2 782 | 16 992 | 2 655 | 456 | 937 | 447 | 🏆 **CloudCastle** |
| Memory growth over 600 requests after warm-up (leaks), KB | **0** | **0** | **0** | **0** | **0** | **0** | **0** | 0 | empate: 7 |

### 5. Calidad del código

| Métrica | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Files with declare(strict_types=1), % (más es mejor) | **100** | 0 | 0 | 97.1 | **100** | **100** | 0 | empate: 3 |
| Final classes, % (más es mejor) | **95.9** | 38.5 | 58.3 | 6.7 | 0 | 0 | 75 | 🏆 **CloudCastle** |
| Methods with a return type, % (más es mejor) | **98.4** | 84.2 | 82.8 | 79.1 | 70.4 | 1.6 | 0 | 🏆 **CloudCastle** |
| Third-party runtime dependencies (menos es mejor) | **0** | 4 | 4 | 2 | 4 | **0** | **0** | empate: 3 |
| Minimum PHP version | 8.1 | 7.2 | 8.1 | 7.1 | 8.1 | 8.0 | 5.6 | — |

¹ ext-curl — llamadas nativas sin solución completa; se muestra como contexto, fuera de competición.

<!-- COMPARISON:END -->

---

[🇷🇺 Русский](../../README.md) · [🇬🇧 English](../en/README.md) · [🇩🇪 Deutsch](../de/README.md) · [🇫🇷 Français](../fr/README.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/README.md)
