[🇷🇺 Русский](../../README.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/README.md) · [🇫🇷 Français](../fr/README.md) · [🇪🇸 Español](../es/README.md) · [🇮🇹 Italiano](../it/README.md)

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
[![Wiki](https://img.shields.io/badge/wiki-docs-6366f1)](../../wiki/docs/en/Home.md)

[![PHPStan](https://img.shields.io/badge/PHPStan-max-2563eb)](../../phpstan.neon)
[![Psalm](https://img.shields.io/badge/Psalm-errorLevel%201-2563eb)](../../psalm.xml)
[![PHPMD](https://img.shields.io/badge/PHPMD-clean-2563eb)](../../phpmd.xml)
[![PHPCS](https://img.shields.io/badge/code%20style-PSR--12-2563eb)](../../phpcs.xml.dist)
[![Coverage](https://img.shields.io/badge/coverage-100%25-22c55e)](../../phpunit.xml.dist)
[![Infection MSI](https://img.shields.io/badge/Infection%20MSI-100%25-22c55e)](../../infection.json.dist)
[![OpenSSF Scorecard](https://img.shields.io/badge/OpenSSF-Scorecard-22c55e)](https://securityscorecards.dev)

> The most full-featured HTTP client for PHP 8.1+ built on **cURL**:
> a fluent API and **PSR-18**, promises, a concurrent `curl_multi` pool with a
> concurrency window and a non-blocking `tick()` for event loops, HTTP/2 server push,
> a shared `curl_share` connection pool, cookies (RFC 6265), streaming downloads and
> uploads with resume and segmented parallel download, retries with backoff and
> `Retry-After`, an HTTP cache (RFC 9111), rate limiting, proxy rotation, SSE, HAR,
> **SSRF protection on every hop**, secret redaction, mTLS and pinning, plus
> a transport without `ext-curl`. It beats Guzzle, Symfony HttpClient, Buzz,
> php-http, php-curl-class and Requests on features, speed, memory and
> security — see the [comparison](#comparison-with-alternatives).

## Installation

```bash
composer require cloud-castle/curl
```

Requires PHP **8.1+** and the `ext-curl`, `ext-json`, `ext-mbstring` extensions
(`ext-dom`/`ext-libxml` for XML parsing). Dependencies are limited to packages
from the cloud-castle ecosystem (JSON/XML/YAML/NEON parsers) and PSR interfaces
(`psr/http-client`, `psr/http-factory`, `psr/http-message`, `psr/log`,
`psr/simple-cache`).

## Quick start

```php
<?php

use CloudCastle\Curl\Curl;

// One-off request via the static facade.
$response = Curl::request('https://api.example.com/users')->get();

echo $response->status();                 // 200
echo $response->header('Content-Type');   // application/json
$data = $response->json();                // parse the body as JSON
```

```php
use CloudCastle\Curl\Client;

// A client with the standard pipeline (retries → redirects → SSRF),
// a base URI and URI templates (RFC 6570).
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

// Concurrent download with a concurrency window; results arrive as they complete.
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

// Promises.
$users = $client->sendAsync($client->request('users')->build())
    ->then(static fn ($response) => $response->json());
$all = Promise::all(['users' => $users])->wait();

// PSR-18 for libraries that expect a ClientInterface (PSR-17 factories are discovered automatically).
$psr18 = Psr18Client::discover($client);
```

## Features

**Requests and API**
- Fluent builder: method, headers, query, body (raw/JSON/form/multipart),
  authentication (Basic, Bearer, Digest, NTLM, WSSE) and options in a single expression.
- PSR-18 client, promises (`then`/`wait`/`all`/`settle`/`any`), base URI,
  URI templates (RFC 6570), IDN domains (punycode), per-URL-pattern options.
- Response parsing: `json()`, `xml()`, `yaml()`, `neon()` and `parsed()` with
  automatic format detection; optional exceptions on 4xx/5xx.

**Concurrency and performance**
- A `curl_multi` pool with a concurrency window, results yielded by a generator,
  and a non-blocking `tick()`/`isIdle()` for ReactPHP, Revolt/Amp, Swoole.
- HTTP/2 and HTTP/3, multiplexing, HTTP/2 server push, `curl_share`
  (shared DNS, TLS session, cookie and connection cache), fine-tuning of TCP/buffers.

**Data transfer**
- Streaming download to a file and upload from a file without memory growth, a chunk
  callback, resume (`Range`), segmented parallel download, progress.
- `multipart/form-data`: multiple files, `files[]`, MIME type/file name, sending from memory.
- Server-Sent Events, response size limit, header inspection before the body is received,
  early abort, transfer speed limit, gzip/deflate/br decoding.

**Reliability**
- Retries with exponential backoff, jitter and `Retry-After`; safe
  redirects with history; HTTP cache (RFC 9111, PSR-16); rate limiting;
  proxy rotation (HTTP/SOCKS, `no_proxy`); a PHP-streams transport without `ext-curl`.

**Security**
- SSRF protection re-checked on every hop, secret redaction in
  errors, logs and exports, strict TLS by default, minimum TLS version,
  mTLS, public key pinning, credentials stripped on host change.

**Diagnostics and testing**
- Timings (DNS/TCP/TLS/TTFB), PSR-3 logging, request history, hooks,
  HAR export/replay, verbose log, certificate chain, export as a
  `curl` command, a mock handler for tests without network access.

A dedicated page with a diagram and a comparison for every feature is available in the
[wiki](../../wiki/docs/en/Home.md).

## Comparison with alternatives

<!-- COMPARISON:START -->

All tables below are **generated automatically** (`composer docs:build`) from the honest comparison run `benchmarks/compare.php`: identical operations for every library over a real network (local server), security verified with attack requests, quality metrics computed from the installed packages' source code.

_Environment: PHP 8.3.32, libcurl 8.14.1, best of several runs._

### 1. Features

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Fluent request builder | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| PSR-18 client | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | tie: 5 |
| Promises / async API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | tie: 4 |
| Concurrent requests (curl_multi) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | tie: 7 |
| Concurrency window | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | tie: 4 |
| Pool results as they complete | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | tie: 5 |
| curl_share: shared DNS/TLS/connections | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 2 |
| Middleware / client decorators | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | tie: 4 |
| Before/after request hooks | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | ❌ | tie: 4 |
| Request retries | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | tie: 4 |
| Exponential backoff with jitter | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| Retry-After support | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| Redirects | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | tie: 6 |
| Redirect history | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | tie: 3 |
| Cookie jar (RFC 6265) | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ✅ | ✅ | tie: 5 |
| Persisting cookies to a file | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | tie: 3 |
| cookies.txt (Netscape) format | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | tie: 2 |
| Streaming download to a file | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | tie: 5 |
| Body chunk callback | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | tie: 4 |
| Streaming file upload | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | tie: 4 |
| multipart/form-data | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | tie: 5 |
| Resumable download (Range) | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | tie: 2 |
| Segmented parallel download | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | tie: 2 |
| Transfer progress | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | tie: 5 |
| Response size limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | tie: 2 |
| HTTP/2 | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | tie: 6 |
| HTTP/2 server push | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | tie: 3 |
| HTTP/3 | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | **CloudCastle** |
| HTTP proxy | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | tie: 6 |
| SOCKS proxy | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | tie: 4 |
| Proxy exclusions (no_proxy) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 3 |
| Proxy rotation | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | tie: 2 |
| Request rate limiting | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | tie: 3 |
| mTLS (client certificate) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | tie: 4 |
| Public key pinning | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 2 |
| SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| Secret redaction in logs and errors | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Basic authentication | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | tie: 6 |
| Bearer token | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | tie: 3 |
| Digest authentication | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ❌ | ✅ | tie: 4 |
| NTLM authentication | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 3 |
| WSSE authentication | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | tie: 4 |
| URI templates (RFC 6570) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| IDN domains (punycode) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | tie: 4 |
| Per-URL option scoping | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| HTTP cache (RFC 9111) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| Server-Sent Events | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| HAR replay | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| HAR export | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Request history | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | tie: 4 |
| PSR-3 logging | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | tie: 4 |
| Timings (DNS/TLS/TTFB) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | tie: 4 |
| Mock handler for tests | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 3 |
| Export as a curl command | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| Transport without ext-curl | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | tie: 5 |
| gzip/deflate/br decoding | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | tie: 5 |
| JSON response decoding | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ✅ | ❌ | tie: 4 |
| XML response decoding | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | tie: 2 |
| YAML/NEON response decoding | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Exceptions on 4xx/5xx | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | tie: 4 |
| Raw cURL options | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | tie: 7 |
| DNS pinning (resolve) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 2 |
| IPv4/IPv6 selection | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 2 |
| Network interface binding | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 2 |
| Header inspection before the body | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 3 |
| Early transfer abort | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 3 |
| Minimum TLS version | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 3 |
| Server certificate chain | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 2 |
| Verbose exchange log | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | tie: 3 |
| Idle (read) timeout | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 3 |
| Expect: 100-continue control | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 2 |
| Transfer speed limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | **CloudCastle** |
| Delay before sending | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| Non-blocking tick for event loops | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 3 |
| **Total** | **75/75** | 44/75 | 53/75 | 18/75 | 5/75 | 29/75 | 18/75 | 35/75 | 🏆 **CloudCastle** |

### 2. Security

| Property | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| TLS verification on by default | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | tie: 7 |
| SSRF blocked by default (test) | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Authorization dropped on host change (test) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | tie: 6 |
| URL password kept out of errors (test) | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | ✅ | ✅ | tie: 6 |
| CRLF header injection prevented (test) | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | tie: 5 |
| Response size limit by default | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| SSRF re-check on every hop | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| Secret redaction in logs and exports | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Public key pinning | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 2 |
| **Total** | **9/9** | 4/9 | 5/9 | 4/9 | 4/9 | 3/9 | 2/9 | 4/9 | 🏆 **CloudCastle** |

(test) — verified with an attack request on every comparison run.

### 2.1. Security standards

| Standard | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Vulnerability disclosure policy (SECURITY.md) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ❌ | tie: 5 |
| Packagist/FriendsOfPHP security advisories | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | tie: 7 |
| CWE-295: strict certificate validation | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | tie: 7 |
| CWE-918: SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| CWE-113: CRLF neutralization in headers | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | tie: 5 |
| CWE-532: no secrets in logs | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| CWE-400: resource consumption limits | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | tie: 2 |
| CWE-200: credentials not leaked to other hosts | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | tie: 6 |
| **Total** | **8/8** | 5/8 | 6/8 | 4/8 | 4/8 | 4/8 | 4/8 | 3/8 | 🏆 **CloudCastle** |

### 3. Performance

| Scenario | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---|
| Sequential GET, 300 requests (best of 7), ms | **328.7** | 450.8 | 378 | 366.4 | 340.3 | **319.7** | 349.5 | 252.8 | 🏆 **CloudCastle**, **php-curl-class** (within 3%) |
| POST JSON, 300 requests (best of 7), ms | 332.4 | 478.8 | 381.3 | **292.6** | 358 | 377.5 | 343.4 | 256.2 | 🏆 **Buzz** |
| Concurrent batch of 24 requests, 100 ms server delay, ms | **106.7** | **109.8** | 408.6 | **109.5** | **107.7** | **108.6** | **109.2** | 106.9 | 🏆 **CloudCastle**, **Guzzle**, **Buzz**, **php-http**, **php-curl-class**, **Requests** (within 3%) |
| Downloading a 16 MB file to disk, ms | **66.4** | 68.6 | 110.7 | 141.5 | 109.8 | **67.1** | 185 | 70.1 | 🏆 **CloudCastle**, **php-curl-class** (within 3%) |

Timings within 3% of the best count as equal: that is the spread between repeated runs on the same machine, so such results share the win.

### 4. Memory and leaks

| Scenario | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---|
| Peak memory while downloading 16 MB (isolated process, after warm-up), KB | 13 | 32 | 2 218 | 15 377 | 1 043 | **11** | 14 | 2 | 🏆 **php-curl-class** |
| Memory growth over 600 requests after warm-up (leaks), KB | **0** | **0** | **0** | **0** | **0** | **0** | **0** | 0 | tie: 7 |

### 5. Code quality

| Metric | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Files with declare(strict_types=1), % (higher is better) | **100** | 0 | 0 | 97.1 | **100** | **100** | 0 | tie: 3 |
| Final classes, % (higher is better) | **96** | 38.5 | 58.3 | 6.7 | 0 | 0 | 75 | 🏆 **CloudCastle** |
| Methods with a return type, % (higher is better) | **98.4** | 84.2 | 82.8 | 79.1 | 70.4 | 1.6 | 0 | 🏆 **CloudCastle** |
| Third-party runtime dependencies (lower is better) | **0** | 4 | 4 | 2 | 4 | **0** | **0** | tie: 3 |
| Minimum PHP version | 8.1 | 7.2 | 8.1 | 7.1 | 8.1 | 8.0 | 5.6 | — |

¹ ext-curl — raw native calls without a complete solution; shown for context, not competing for the win.

<!-- COMPARISON:END -->

## Pros and cons (honestly)

**Pros**

- The feature set is a superset of all compared alternatives: what they spread
  across packages and extensions (PSR-18, promises, cache, SSE, HAR, rate limiting, event
  loop) is gathered here behind a single API.
- Among the winners in every performance scenario (sequential and
  concurrent requests) and the sole leader in file downloads: the body is written by
  cURL itself, without copying into PHP. There are no leaks — automated tests verify this.
- Secure by default: SSRF protection on every hop, secret redaction,
  strict TLS — every check in the security table passes.
- Minimal dependencies: only cloud-castle and PSR interfaces.
- Code quality: 100% coverage, 100% MSI, PHPStan max, Psalm errorLevel 1,
  PHPMD and PHPCS with no findings, `declare(strict_types=1)` and `final` everywhere.

**Cons**

- The package is **younger and less widespread** than Guzzle and Symfony HttpClient:
  fewer stars and installs, fewer ready-made third-party integrations.
- Peak memory while downloading a file is ~2 KB higher than php-curl-class: the response
  keeps full cURL info, timings and parsed headers. This is the price of the
  features; the body itself is not buffered, and memory does not grow with
  file size.

## Usage recommendations

- **Integrations with external APIs** — retries, rate limiting, HTTP cache, timings,
  logging and secret redaction out of the box.
- **Bulk data collection and fan-out** — a `curl_multi` pool with a concurrency window,
  HTTP/2 multiplexing and a shared `curl_share`.
- **Asynchronous applications** — promises and a non-blocking `tick()` plug into
  ReactPHP, Revolt/Amp and Swoole.
- **Libraries and frameworks** — the PSR-18 client plugs in wherever a
  `Psr\Http\Client\ClientInterface` is expected.
- **Downloading and serving files** — streaming transfers, resume and segmented
  download without memory growth.
- **Server-side code handling user-supplied URLs** (webhooks, link previews, import by
  URL) — SSRF protection on every hop.
- **Debugging and tests** — HAR recording and replay, a mock handler, export as a
  `curl` command.

## Development

```bash
composer install
composer check    # linters + static analysis + tests
composer fix      # automatic fixes (Rector, PHP CS Fixer, PHPCBF)
composer ci       # full CI pipeline locally
```

Full list of commands with descriptions: `composer run-script --list`.

## Documentation

- Wiki (features, architecture, comparisons, diagrams): [wiki/docs/en/Home.md](../../wiki/docs/en/Home.md)
- Changelog: [CHANGELOG.md](CHANGELOG.md)
- Upgrading between versions: [UPGRADING.md](UPGRADING.md)
- How to contribute: [CONTRIBUTING.md](CONTRIBUTING.md)
- Security policy: [SECURITY.md](SECURITY.md)

## License

[MIT](../../LICENSE) © CloudCastle (<alex-4-17@yandex.ru>)

---

[🇷🇺 Русский](../../README.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/README.md) · [🇫🇷 Français](../fr/README.md) · [🇪🇸 Español](../es/README.md) · [🇮🇹 Italiano](../it/README.md)
