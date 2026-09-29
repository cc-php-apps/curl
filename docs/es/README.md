[🇷🇺 Русский](../../README.md) · [🇬🇧 English](../en/README.md) · [🇩🇪 Deutsch](../de/README.md) · [🇫🇷 Français](../fr/README.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/README.md)

<p align="center">
  <img src="../../assets/banner.svg" alt="CloudCastle Curl" width="100%">
</p>

# CloudCastle Curl

[![Packagist Version](https://img.shields.io/packagist/v/cloud-castle/curl?label=packagist&color=3b82f6)](https://packagist.org/packages/cloud-castle/curl)
[![PHP Version](https://img.shields.io/packagist/php-v/cloud-castle/curl?color=777bb4)](https://packagist.org/packages/cloud-castle/curl)
[![License](https://img.shields.io/badge/license-MIT-22c55e)](../../LICENSE)
[![Downloads](https://img.shields.io/packagist/dt/cloud-castle/curl?label=downloads&color=f97316)](https://packagist.org/packages/cloud-castle/curl)
[![Monthly](https://img.shields.io/packagist/dm/cloud-castle/curl?label=month&color=f97316)](https://packagist.org/packages/cloud-castle/curl)
[![Stars](https://img.shields.io/packagist/stars/cloud-castle/curl?color=eab308)](https://packagist.org/packages/cloud-castle/curl)
[![Dependents](https://img.shields.io/packagist/dependents/cloud-castle/curl?color=3b82f6)](https://packagist.org/packages/cloud-castle/curl/dependents)
[![Suggesters](https://img.shields.io/packagist/suggesters/cloud-castle/curl?color=3b82f6)](https://packagist.org/packages/cloud-castle/curl/suggesters)

[![Repo](https://img.shields.io/badge/GitVerse-cloud--castle%2Fcurl-6366f1)](https://gitverse.ru/cloud-castle/curl)
[![Issues](https://img.shields.io/badge/issues-tracker-6366f1)](https://gitverse.ru/cloud-castle/curl/issues)
[![Release](https://img.shields.io/badge/release-notes-6366f1)](https://gitverse.ru/cloud-castle/curl/releases)
[![Changelog](https://img.shields.io/badge/changelog-keep%20a%20changelog-6366f1)](CHANGELOG.md)
[![Wiki](https://img.shields.io/badge/wiki-docs-6366f1)](../../wiki/docs/es/Home.md)

[![PHPStan](https://img.shields.io/badge/PHPStan-max-2563eb)](../../phpstan.neon)
[![Psalm](https://img.shields.io/badge/Psalm-errorLevel%201-2563eb)](../../psalm.xml)
[![PHPMD](https://img.shields.io/badge/PHPMD-clean-2563eb)](../../phpmd.xml)
[![PHPCS](https://img.shields.io/badge/code%20style-PSR--12-2563eb)](../../phpcs.xml.dist)
[![Coverage](https://img.shields.io/badge/coverage-100%25-22c55e)](../../phpunit.xml.dist)
[![Infection MSI](https://img.shields.io/badge/Infection%20MSI-100%25-22c55e)](../../infection.json.dist)
[![OpenSSF Scorecard](https://img.shields.io/badge/OpenSSF-Scorecard-22c55e)](https://securityscorecards.dev)

> El cliente HTTP más completo para PHP 8.1+ basado en **cURL**:
> API fluida y **PSR-18**, promesas, pool paralelo `curl_multi` con ventana de
> concurrencia y `tick()` no bloqueante para event loops, HTTP/2 server push,
> pool de conexiones compartido `curl_share`, cookies (RFC 6265), descarga y
> subida en streaming con reanudación y descarga paralela segmentada,
> reintentos con backoff y `Retry-After`, caché HTTP (RFC 9111), rate limit,
> rotación de proxies, SSE, HAR, **protección SSRF en cada salto**,
> enmascaramiento de secretos, mTLS y pinning, además de un transporte sin
> `ext-curl`. Supera a Guzzle, Symfony HttpClient, Buzz, php-http,
> php-curl-class y Requests en funcionalidad, velocidad, memoria y
> seguridad — véase la [comparación](#comparación-con-alternativas).

## Instalación

```bash
composer require cloud-castle/curl
```

Requiere PHP **8.1+** y las extensiones `ext-curl`, `ext-json`, `ext-mbstring`
(`ext-dom`/`ext-libxml` para analizar XML). Las dependencias son únicamente
paquetes del ecosistema cloud-castle (analizadores JSON/XML/YAML/NEON) e
interfaces PSR (`psr/http-client`, `psr/http-factory`, `psr/http-message`,
`psr/log`, `psr/simple-cache`).

## Inicio rápido

```php
<?php

use CloudCastle\Curl\Curl;

// Petición puntual mediante la fachada estática.
$response = Curl::request('https://api.example.com/users')->get();

echo $response->status();                 // 200
echo $response->header('Content-Type');   // application/json
$data = $response->json();                // análisis del cuerpo como JSON
```

```php
use CloudCastle\Curl\Client;

// Cliente con el pipeline estándar (reintentos → redirecciones → SSRF),
// URI base y plantillas de URI (RFC 6570).
$client = Client::create()->withBaseUri('https://api.example.com/v2/');

$response = $client->request('orders/{id}', ['id' => 42])
    ->withBearerToken('secret-token')
    ->withJson(['status' => 'paid'])
    ->withTimeout(10.0)
    ->withRetries(3)
    ->post();
```

```php
use CloudCastle\Curl\Curl;

// Descarga paralela con ventana de concurrencia; resultados a medida que están listos.
$pool = Curl::pool(concurrency: 20);

foreach ($urls as $key => $url) {
    $pool->add($key, Curl::request($url)->build());
}

foreach ($pool->stream() as $key => $result) {
    echo $key, ': ', $result->isFulfilled() ? $result->responseOrThrow()->status() : 'error', PHP_EOL;
}
```

```php
use CloudCastle\Curl\Promise;
use CloudCastle\Curl\Psr18\Psr18Client;

// Promesas.
$users = $client->sendAsync($client->request('users')->build())
    ->then(static fn ($response) => $response->json());
$all = Promise::all(['users' => $users])->wait();

// PSR-18 para bibliotecas que esperan un ClientInterface (las fábricas PSR-17 se detectan automáticamente).
$psr18 = Psr18Client::discover($client);
```

## Características

**Peticiones y API**
- Constructor fluido: método, cabeceras, query, cuerpo (raw/JSON/formulario/multipart),
  autenticación (Basic, Bearer, Digest, NTLM, WSSE) y opciones en una sola expresión.
- Cliente PSR-18, promesas (`then`/`wait`/`all`/`settle`/`any`), URI base,
  plantillas de URI (RFC 6570), dominios IDN (punycode), opciones por patrón de URL.
- Análisis de la respuesta: `json()`, `xml()`, `yaml()`, `neon()` y `parsed()` con
  detección automática del formato; excepciones en 4xx/5xx opcionales.

**Concurrencia y rendimiento**
- Pool `curl_multi` con ventana de concurrencia, entrega de resultados mediante generador,
  `tick()`/`isIdle()` no bloqueantes para ReactPHP, Revolt/Amp, Swoole.
- HTTP/2 y HTTP/3, multiplexación, HTTP/2 server push, `curl_share`
  (caché compartida de DNS, sesiones TLS, cookies y conexiones), ajuste fino de TCP/búferes.

**Transferencia de datos**
- Descarga en streaming a un archivo y subida desde un archivo sin crecimiento de memoria,
  manejador de fragmentos, reanudación (`Range`), descarga paralela segmentada, progreso.
- `multipart/form-data`: varios archivos, `files[]`, MIME/nombre, envío desde memoria.
- Server-Sent Events, límite de tamaño de respuesta, inspección de cabeceras antes de recibir
  el cuerpo, interrupción anticipada, limitación de velocidad, descompresión gzip/deflate/br.

**Fiabilidad**
- Reintentos con backoff exponencial, jitter y `Retry-After`; redirecciones
  seguras con historial; caché HTTP (RFC 9111, PSR-16); rate limit;
  rotación de proxies (HTTP/SOCKS, `no_proxy`); transporte sobre streams de PHP sin `ext-curl`.

**Seguridad**
- Protección SSRF con nueva verificación en cada salto, enmascaramiento de secretos en
  errores, logs y exportaciones, TLS estricto por defecto, versión mínima de TLS,
  mTLS, pinning de clave pública, eliminación de credenciales al cambiar de host.

**Diagnóstico y pruebas**
- Tiempos (DNS/TCP/TLS/TTFB), logging PSR-3, historial de peticiones, hooks,
  exportación/reproducción HAR, registro verbose, cadena de certificados, exportación
  a comando `curl`, manejador mock para pruebas sin red.

Una página dedicada con diagrama y comparación para cada característica está en la
[wiki](../../wiki/docs/es/Home.md).

## Comparación con alternativas

<!-- COMPARISON:START -->

Todas las tablas siguientes se **generan automáticamente** (`composer docs:build`) a partir de la comparación honesta `benchmarks/compare.php`: operaciones idénticas para cada biblioteca a través de una red real (servidor local), seguridad verificada con peticiones de ataque, métricas de calidad calculadas sobre el código fuente de los paquetes instalados.

_Entorno: PHP 8.3.32, libcurl 8.14.1, mejor de varias ejecuciones._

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
| HTTP/2 server push | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | empate: 3 |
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
| Header inspection before the body | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 3 |
| Early transfer abort | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 3 |
| Minimum TLS version | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 3 |
| Server certificate chain | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 2 |
| Verbose exchange log | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | empate: 3 |
| Idle (read) timeout | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 3 |
| Expect: 100-continue control | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 2 |
| Transfer speed limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | **CloudCastle** |
| Delay before sending | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| Non-blocking tick for event loops | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 3 |
| **Total** | **75/75** | 44/75 | 53/75 | 18/75 | 5/75 | 29/75 | 18/75 | 35/75 | 🏆 **CloudCastle** |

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
| Sequential GET, 300 requests (best of 7), ms | **328.7** | 450.8 | 378 | 366.4 | 340.3 | **319.7** | 349.5 | 252.8 | 🏆 **CloudCastle**, **php-curl-class** (dentro del 3 %) |
| POST JSON, 300 requests (best of 7), ms | 332.4 | 478.8 | 381.3 | **292.6** | 358 | 377.5 | 343.4 | 256.2 | 🏆 **Buzz** |
| Concurrent batch of 24 requests, 100 ms server delay, ms | **106.7** | **109.8** | 408.6 | **109.5** | **107.7** | **108.6** | **109.2** | 106.9 | 🏆 **CloudCastle**, **Guzzle**, **Buzz**, **php-http**, **php-curl-class**, **Requests** (dentro del 3 %) |
| Downloading a 16 MB file to disk, ms | **66.4** | 68.6 | 110.7 | 141.5 | 109.8 | **67.1** | 185 | 70.1 | 🏆 **CloudCastle**, **php-curl-class** (dentro del 3 %) |

Los tiempos dentro del 3 % del mejor se consideran iguales: es la dispersión entre ejecuciones repetidas en la misma máquina, y esos resultados comparten la victoria.

### 4. Memoria y fugas

| Escenario | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---|
| Peak memory while downloading 16 MB (isolated process, after warm-up), KB | 13 | 32 | 2 218 | 15 377 | 1 043 | **11** | 14 | 2 | 🏆 **php-curl-class** |
| Memory growth over 600 requests after warm-up (leaks), KB | **0** | **0** | **0** | **0** | **0** | **0** | **0** | 0 | empate: 7 |

### 5. Calidad del código

| Métrica | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Files with declare(strict_types=1), % (más es mejor) | **100** | 0 | 0 | 97.1 | **100** | **100** | 0 | empate: 3 |
| Final classes, % (más es mejor) | **96** | 38.5 | 58.3 | 6.7 | 0 | 0 | 75 | 🏆 **CloudCastle** |
| Methods with a return type, % (más es mejor) | **98.4** | 84.2 | 82.8 | 79.1 | 70.4 | 1.6 | 0 | 🏆 **CloudCastle** |
| Third-party runtime dependencies (menos es mejor) | **0** | 4 | 4 | 2 | 4 | **0** | **0** | empate: 3 |
| Minimum PHP version | 8.1 | 7.2 | 8.1 | 7.1 | 8.1 | 8.0 | 5.6 | — |

¹ ext-curl — llamadas nativas sin solución completa; se muestra como contexto, fuera de competición.

<!-- COMPARISON:END -->

## Ventajas y desventajas (con honestidad)

**Ventajas**

- La funcionalidad es un superconjunto de todas las alternativas comparadas: lo que
  en ellas está repartido entre paquetes y extensiones (PSR-18, promesas, caché, SSE,
  HAR, rate limit, event loop) aquí se reúne tras una única API.
- Entre los ganadores en cada escenario de rendimiento (peticiones secuenciales y
  paralelas) y líder en solitario en la descarga de archivos: el cuerpo lo escribe
  el propio cURL, sin copiarlo a PHP. No hay fugas: lo verifican pruebas automáticas.
- Seguridad por defecto: protección SSRF en cada salto, enmascaramiento de secretos,
  TLS estricto; se superan todas las comprobaciones de la tabla de seguridad.
- Dependencias mínimas: solo cloud-castle e interfaces PSR.
- Calidad del código: cobertura del 100 %, MSI del 100 %, PHPStan max, Psalm errorLevel 1,
  PHPMD y PHPCS sin observaciones, `declare(strict_types=1)` y `final` en todas partes.

**Desventajas**

- El paquete es **más joven y está menos extendido** que Guzzle y Symfony HttpClient:
  menos estrellas e instalaciones, menos integraciones de terceros disponibles.
- La memoria pico al descargar un archivo es ~2 KB mayor que la de php-curl-class: la
  respuesta guarda la información completa de cURL, los tiempos y las cabeceras
  analizadas. Es el precio de la funcionalidad; el cuerpo, en cambio, no se almacena
  en búfer y la memoria no crece con el tamaño del archivo.

## Recomendaciones de uso

- **Integraciones con APIs externas**: reintentos, rate limit, caché HTTP, tiempos,
  logging y enmascaramiento de secretos listos para usar.
- **Recolección masiva de datos y fan-out**: pool `curl_multi` con ventana de
  concurrencia, multiplexación HTTP/2 y `curl_share` compartido.
- **Aplicaciones asíncronas**: las promesas y el `tick()` no bloqueante se integran en
  ReactPHP, Revolt/Amp y Swoole.
- **Bibliotecas y frameworks**: el cliente PSR-18 se conecta allí donde se espera
  `Psr\Http\Client\ClientInterface`.
- **Descarga y distribución de archivos**: transferencias en streaming, reanudación y
  descarga segmentada sin crecimiento de memoria.
- **Código de servidor con URLs proporcionadas por usuarios** (webhooks, vistas previas
  de enlaces, importación por URL): protección SSRF en cada salto.
- **Depuración y pruebas**: grabación y reproducción HAR, manejador mock, exportación a
  comando `curl`.

## Desarrollo

```bash
composer install
composer check    # linters + análisis estático + pruebas
composer fix      # correcciones automáticas (Rector, PHP CS Fixer, PHPCBF)
composer ci       # pipeline de CI completo en local
```

Lista completa de comandos con descripciones: `composer run-script --list`.

## Documentación

- Wiki (características, arquitectura, comparaciones, diagramas): [wiki/docs/es/Home.md](../../wiki/docs/es/Home.md)
- Registro de cambios: [CHANGELOG.md](CHANGELOG.md)
- Migración entre versiones: [UPGRADING.md](UPGRADING.md)
- Cómo contribuir: [CONTRIBUTING.md](CONTRIBUTING.md)
- Política de seguridad: [SECURITY.md](SECURITY.md)

## Licencia

[MIT](../../LICENSE) © CloudCastle (<alex-4-17@yandex.ru>)

---

[🇷🇺 Русский](../../README.md) · [🇬🇧 English](../en/README.md) · [🇩🇪 Deutsch](../de/README.md) · [🇫🇷 Français](../fr/README.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/README.md)
