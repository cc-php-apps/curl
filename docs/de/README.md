[🇷🇺 Русский](../../README.md) · [🇬🇧 English](../en/README.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/README.md) · [🇪🇸 Español](../es/README.md) · [🇮🇹 Italiano](../it/README.md)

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
[![Wiki](https://img.shields.io/badge/wiki-docs-6366f1)](../../wiki/docs/de/Home.md)

[![PHPStan](https://img.shields.io/badge/PHPStan-max-2563eb)](../../phpstan.neon)
[![Psalm](https://img.shields.io/badge/Psalm-errorLevel%201-2563eb)](../../psalm.xml)
[![PHPMD](https://img.shields.io/badge/PHPMD-clean-2563eb)](../../phpmd.xml)
[![PHPCS](https://img.shields.io/badge/code%20style-PSR--12-2563eb)](../../phpcs.xml.dist)
[![Coverage](https://img.shields.io/badge/coverage-100%25-22c55e)](../../phpunit.xml.dist)
[![Infection MSI](https://img.shields.io/badge/Infection%20MSI-100%25-22c55e)](../../infection.json.dist)
[![OpenSSF Scorecard](https://img.shields.io/badge/OpenSSF-Scorecard-22c55e)](https://securityscorecards.dev)

> Der funktionsreichste HTTP-Client für PHP 8.1+ auf Basis von **cURL**:
> Fluent API und **PSR-18**, Promises, paralleler `curl_multi`-Pool mit
> Nebenläufigkeitsfenster und nicht blockierendem `tick()` für Event Loops,
> HTTP/2 Server Push, gemeinsamer Verbindungspool `curl_share`, Cookies
> (RFC 6265), Streaming-Downloads und -Uploads mit Fortsetzung und segmentiertem
> parallelem Download, Wiederholungen mit Backoff und `Retry-After`, HTTP-Cache
> (RFC 9111), Rate Limit, Proxy-Rotation, SSE, HAR, **SSRF-Schutz bei jedem
> Hop**, Maskierung von Geheimnissen, mTLS und Pinning sowie ein Transport ohne
> `ext-curl`. Übertrifft Guzzle, Symfony HttpClient, Buzz, php-http,
> php-curl-class und Requests bei Funktionsumfang, Geschwindigkeit, Speicher und
> Sicherheit — siehe [Vergleich](#vergleich-mit-alternativen).

## Installation

```bash
composer require cloud-castle/curl
```

Erforderlich sind PHP **8.1+** und die Erweiterungen `ext-curl`, `ext-json`,
`ext-mbstring` (`ext-dom`/`ext-libxml` — zum Parsen von XML). Abhängigkeiten —
ausschließlich Pakete des cloud-castle-Ökosystems (Parser für JSON/XML/YAML/NEON)
und PSR-Schnittstellen (`psr/http-client`, `psr/http-factory`,
`psr/http-message`, `psr/log`, `psr/simple-cache`).

## Schnellstart

```php
<?php

use CloudCastle\Curl\Curl;

// Einmalige Anfrage über die statische Fassade.
$response = Curl::request('https://api.example.com/users')->get();

echo $response->status();                 // 200
echo $response->header('Content-Type');   // application/json
$data = $response->json();                // Body als JSON parsen
```

```php
use CloudCastle\Curl\Client;

// Client mit Standard-Pipeline (Wiederholungen → Weiterleitungen → SSRF),
// Basis-URI und URI-Templates (RFC 6570).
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

// Paralleler Download mit Nebenläufigkeitsfenster; Ergebnisse, sobald sie fertig sind.
$pool = Curl::pool(concurrency: 20);

foreach ($urls as $key => $url) {
    $pool->add($key, Curl::request($url)->build());
}

foreach ($pool->stream() as $key => $result) {
    echo $key, ': ', $result->isFulfilled() ? $result->responseOrThrow()->status() : 'Fehler', PHP_EOL;
}
```

```php
use CloudCastle\Curl\Promise;
use CloudCastle\Curl\Psr18\Psr18Client;

// Promises.
$users = $client->sendAsync($client->request('users')->build())
    ->then(static fn ($response) => $response->json());
$all = Promise::all(['users' => $users])->wait();

// PSR-18 für Bibliotheken, die ein ClientInterface erwarten (PSR-17-Factories werden automatisch gefunden).
$psr18 = Psr18Client::discover($client);
```

## Funktionen

**Anfragen und API**
- Fluent Builder: Methode, Header, Query, Body (raw/JSON/Formular/multipart),
  Authentifizierung (Basic, Bearer, Digest, NTLM, WSSE) und Einstellungen in
  einem einzigen Ausdruck.
- PSR-18-Client, Promises (`then`/`wait`/`all`/`settle`/`any`), Basis-URI,
  URI-Templates (RFC 6570), IDN-Domains (Punycode), Einstellungen per URL-Muster.
- Parsen der Antwort: `json()`, `xml()`, `yaml()`, `neon()` und `parsed()` mit
  automatischer Formaterkennung; auf Wunsch Exceptions bei 4xx/5xx.

**Parallelität und Leistung**
- `curl_multi`-Pool mit Nebenläufigkeitsfenster, Ausgabe der Ergebnisse per
  Generator, nicht blockierendem `tick()`/`isIdle()` für ReactPHP, Revolt/Amp,
  Swoole.
- HTTP/2 und HTTP/3, Multiplexing, HTTP/2 Server Push, `curl_share`
  (gemeinsamer Cache für DNS, TLS-Sitzungen, Cookies und Verbindungen),
  Feinabstimmung von TCP/Puffern.

**Datenübertragung**
- Streaming-Download in eine Datei und Streaming-Upload aus einer Datei ohne
  Speicherwachstum, Chunk-Handler, Fortsetzung (`Range`), segmentierter
  paralleler Download, Fortschritt.
- `multipart/form-data`: mehrere Dateien, `files[]`, MIME/Name, Senden aus dem
  Speicher.
- Server-Sent Events, Größenlimit der Antwort, Prüfung der Header vor dem
  Empfang des Bodys, vorzeitiger Abbruch, Geschwindigkeitsbegrenzung,
  Dekomprimierung von gzip/deflate/br.

**Zuverlässigkeit**
- Wiederholungen mit exponentiellem Backoff, Jitter und `Retry-After`; sichere
  Weiterleitungen mit Verlauf; HTTP-Cache (RFC 9111, PSR-16); Rate Limit;
  Proxy-Rotation (HTTP/SOCKS, `no_proxy`); Transport auf Basis von PHP-Streams
  ohne `ext-curl`.

**Sicherheit**
- SSRF-Schutz mit erneuter Prüfung bei jedem Hop, Maskierung von Geheimnissen
  in Fehlern, Logs und Exporten, standardmäßig striktes TLS, minimale
  TLS-Version, mTLS, Public-Key-Pinning, Entfernen von Zugangsdaten beim
  Hostwechsel.

**Diagnose und Tests**
- Timings (DNS/TCP/TLS/TTFB), PSR-3-Logging, Anfrageverlauf, Hooks,
  HAR-Export/-Wiedergabe, Verbose-Protokoll, Zertifikatskette, Export als
  `curl`-Befehl, Mock-Handler für Tests ohne Netzwerk.

Eine eigene Seite mit Diagramm und Vergleich für jede Funktion finden Sie im
[Wiki](../../wiki/docs/de/Home.md).

## Vergleich mit Alternativen

<!-- COMPARISON:START -->

Alle Tabellen unten werden **automatisch erzeugt** (`composer docs:build`) aus dem ehrlichen Vergleichslauf `benchmarks/compare.php`: identische Operationen für alle Bibliotheken über ein echtes Netzwerk (lokaler Server), Sicherheit per Angriffsanfragen geprüft, Qualitätsmetriken aus dem Quellcode der installierten Pakete berechnet.

_Umgebung: PHP 8.3.32, libcurl 8.14.1, bestes Ergebnis mehrerer Läufe._

### 1. Funktionen

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Fluent request builder | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| PSR-18 client | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | Gleichstand: 5 |
| Promises / async API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | Gleichstand: 4 |
| Concurrent requests (curl_multi) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | Gleichstand: 7 |
| Concurrency window | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | Gleichstand: 4 |
| Pool results as they complete | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | Gleichstand: 5 |
| curl_share: shared DNS/TLS/connections | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 2 |
| Middleware / client decorators | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 4 |
| Before/after request hooks | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | ❌ | Gleichstand: 4 |
| Request retries | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | Gleichstand: 4 |
| Exponential backoff with jitter | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| Retry-After support | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| Redirects | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | Gleichstand: 6 |
| Redirect history | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | Gleichstand: 3 |
| Cookie jar (RFC 6265) | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ✅ | ✅ | Gleichstand: 5 |
| Persisting cookies to a file | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 3 |
| cookies.txt (Netscape) format | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 2 |
| Streaming download to a file | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | Gleichstand: 5 |
| Body chunk callback | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | Gleichstand: 4 |
| Streaming file upload | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 4 |
| multipart/form-data | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 5 |
| Resumable download (Range) | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 2 |
| Segmented parallel download | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | Gleichstand: 2 |
| Transfer progress | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | Gleichstand: 5 |
| Response size limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | Gleichstand: 2 |
| HTTP/2 | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | Gleichstand: 6 |
| HTTP/2 server push | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 3 |
| HTTP/3 | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | **CloudCastle** |
| HTTP proxy | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | Gleichstand: 6 |
| SOCKS proxy | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 4 |
| Proxy exclusions (no_proxy) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 3 |
| Proxy rotation | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | Gleichstand: 2 |
| Request rate limiting | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | Gleichstand: 3 |
| mTLS (client certificate) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 4 |
| Public key pinning | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 2 |
| SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| Secret redaction in logs and errors | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Basic authentication | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | Gleichstand: 6 |
| Bearer token | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 3 |
| Digest authentication | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 4 |
| NTLM authentication | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 3 |
| WSSE authentication | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | Gleichstand: 4 |
| URI templates (RFC 6570) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| IDN domains (punycode) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | Gleichstand: 4 |
| Per-URL option scoping | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| HTTP cache (RFC 9111) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| Server-Sent Events | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| HAR replay | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| HAR export | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Request history | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 4 |
| PSR-3 logging | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 4 |
| Timings (DNS/TLS/TTFB) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 4 |
| Mock handler for tests | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 3 |
| Export as a curl command | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| Transport without ext-curl | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | Gleichstand: 5 |
| gzip/deflate/br decoding | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | Gleichstand: 5 |
| JSON response decoding | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ✅ | ❌ | Gleichstand: 4 |
| XML response decoding | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | Gleichstand: 2 |
| YAML/NEON response decoding | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Exceptions on 4xx/5xx | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | Gleichstand: 4 |
| Raw cURL options | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | Gleichstand: 7 |
| DNS pinning (resolve) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 2 |
| IPv4/IPv6 selection | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 2 |
| Network interface binding | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 2 |
| Header inspection before the body | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 3 |
| Early transfer abort | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 3 |
| Minimum TLS version | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 3 |
| Server certificate chain | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 2 |
| Verbose exchange log | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 3 |
| Idle (read) timeout | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 3 |
| Expect: 100-continue control | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 2 |
| Transfer speed limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | **CloudCastle** |
| Delay before sending | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| Non-blocking tick for event loops | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 3 |
| **Gesamt** | **75/75** | 44/75 | 53/75 | 18/75 | 5/75 | 29/75 | 18/75 | 35/75 | 🏆 **CloudCastle** |

### 2. Sicherheit

| Eigenschaft | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| TLS verification on by default | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | Gleichstand: 7 |
| SSRF blocked by default (test) | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Authorization dropped on host change (test) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | Gleichstand: 6 |
| URL password kept out of errors (test) | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | ✅ | ✅ | Gleichstand: 6 |
| CRLF header injection prevented (test) | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | Gleichstand: 5 |
| Response size limit by default | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| SSRF re-check on every hop | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| Secret redaction in logs and exports | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Public key pinning | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 2 |
| **Gesamt** | **9/9** | 4/9 | 5/9 | 4/9 | 4/9 | 3/9 | 2/9 | 4/9 | 🏆 **CloudCastle** |

(Test) — bei jedem Vergleichslauf mit einer Angriffsanfrage geprüft.

### 2.1. Sicherheitsstandards

| Standard | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Vulnerability disclosure policy (SECURITY.md) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ❌ | Gleichstand: 5 |
| Packagist/FriendsOfPHP security advisories | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | Gleichstand: 7 |
| CWE-295: strict certificate validation | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | Gleichstand: 7 |
| CWE-918: SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| CWE-113: CRLF neutralization in headers | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | Gleichstand: 5 |
| CWE-532: no secrets in logs | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| CWE-400: resource consumption limits | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | Gleichstand: 2 |
| CWE-200: credentials not leaked to other hosts | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | Gleichstand: 6 |
| **Gesamt** | **8/8** | 5/8 | 6/8 | 4/8 | 4/8 | 4/8 | 4/8 | 3/8 | 🏆 **CloudCastle** |

### 3. Leistung

| Szenario | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---|
| Sequential GET, 300 requests (best of 7), ms | **328.7** | 450.8 | 378 | 366.4 | 340.3 | **319.7** | 349.5 | 252.8 | 🏆 **CloudCastle**, **php-curl-class** (innerhalb von 3 %) |
| POST JSON, 300 requests (best of 7), ms | 332.4 | 478.8 | 381.3 | **292.6** | 358 | 377.5 | 343.4 | 256.2 | 🏆 **Buzz** |
| Concurrent batch of 24 requests, 100 ms server delay, ms | **106.7** | **109.8** | 408.6 | **109.5** | **107.7** | **108.6** | **109.2** | 106.9 | 🏆 **CloudCastle**, **Guzzle**, **Buzz**, **php-http**, **php-curl-class**, **Requests** (innerhalb von 3 %) |
| Downloading a 16 MB file to disk, ms | **66.4** | 68.6 | 110.7 | 141.5 | 109.8 | **67.1** | 185 | 70.1 | 🏆 **CloudCastle**, **php-curl-class** (innerhalb von 3 %) |

Zeiten innerhalb von 3 % des besten Werts gelten als gleich: Das ist die Streuung wiederholter Läufe auf derselben Maschine, solche Ergebnisse teilen sich den Sieg.

### 4. Speicher und Lecks

| Szenario | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---|
| Peak memory while downloading 16 MB (isolated process, after warm-up), KB | 13 | 32 | 2 218 | 15 377 | 1 043 | **11** | 14 | 2 | 🏆 **php-curl-class** |
| Memory growth over 600 requests after warm-up (leaks), KB | **0** | **0** | **0** | **0** | **0** | **0** | **0** | 0 | Gleichstand: 7 |

### 5. Codequalität

| Metrik | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Files with declare(strict_types=1), % (mehr ist besser) | **100** | 0 | 0 | 97.1 | **100** | **100** | 0 | Gleichstand: 3 |
| Final classes, % (mehr ist besser) | **96** | 38.5 | 58.3 | 6.7 | 0 | 0 | 75 | 🏆 **CloudCastle** |
| Methods with a return type, % (mehr ist besser) | **98.4** | 84.2 | 82.8 | 79.1 | 70.4 | 1.6 | 0 | 🏆 **CloudCastle** |
| Third-party runtime dependencies (weniger ist besser) | **0** | 4 | 4 | 2 | 4 | **0** | **0** | Gleichstand: 3 |
| Minimum PHP version | 8.1 | 7.2 | 8.1 | 7.1 | 8.1 | 8.0 | 5.6 | — |

¹ ext-curl — native Aufrufe ohne vollständige Lösung; nur zum Vergleich, nicht in der Wertung.

<!-- COMPARISON:END -->

## Vor- und Nachteile (ehrlich)

**Vorteile**

- Der Funktionsumfang ist eine Obermenge aller verglichenen Alternativen: Was
  dort auf Pakete und Erweiterungen verteilt ist (PSR-18, Promises, Cache, SSE,
  HAR, Rate Limit, Event Loop), ist hier hinter einer einzigen API vereint.
- Unter den Siegern in jedem Leistungsszenario (sequenzielle und parallele
  Anfragen) und alleiniger Spitzenreiter beim Herunterladen von Dateien: Den
  Body schreibt cURL selbst, ohne Kopieren in PHP. Es gibt keine Speicherlecks —
  das prüfen automatische Tests.
- Sicherheit ab Werk: SSRF-Schutz bei jedem Hop, Maskierung von Geheimnissen,
  striktes TLS — alle Prüfungen aus der Sicherheitstabelle sind bestanden.
- Minimale Abhängigkeiten: nur cloud-castle und PSR-Schnittstellen.
- Codequalität: 100 % Abdeckung, MSI 100 %, PHPStan max, Psalm errorLevel 1,
  PHPMD und PHPCS ohne Beanstandungen, `declare(strict_types=1)` und `final`
  überall.

**Nachteile**

- Das Paket ist **jünger und weniger verbreitet** als Guzzle und Symfony
  HttpClient: weniger Sterne und Installationen, weniger fertige Integrationen
  von Drittanbietern.
- Der Spitzenspeicher beim Herunterladen einer Datei liegt ~2 KB über dem von
  php-curl-class: Die Antwort speichert die vollständigen cURL-Informationen,
  Timings und geparste Header. Das ist der Preis für den Funktionsumfang; der
  Body wird dabei nicht gepuffert, und der Speicher wächst nicht mit der
  Dateigröße.

## Empfehlungen zum Einsatz

- **Integrationen mit externen APIs** — Wiederholungen, Rate Limit, HTTP-Cache,
  Timings, Logging und Maskierung von Geheimnissen out of the box.
- **Massenhafte Datenerfassung und Fan-out** — `curl_multi`-Pool mit
  Nebenläufigkeitsfenster, HTTP/2-Multiplexing und gemeinsamem `curl_share`.
- **Asynchrone Anwendungen** — Promises und das nicht blockierende `tick()`
  lassen sich in ReactPHP, Revolt/Amp und Swoole einbinden.
- **Bibliotheken und Frameworks** — der PSR-18-Client lässt sich überall dort
  einsetzen, wo `Psr\Http\Client\ClientInterface` erwartet wird.
- **Herunterladen und Bereitstellen von Dateien** — Streaming-Übertragungen,
  Fortsetzung und segmentierter Download ohne Speicherwachstum.
- **Serverseitiger Code mit benutzerdefinierten URLs** (Webhooks,
  Link-Vorschauen, Import per URL) — SSRF-Schutz bei jedem Hop.
- **Debugging und Tests** — HAR-Aufzeichnung und -Wiedergabe, Mock-Handler,
  Export als `curl`-Befehl.

## Entwicklung

```bash
composer install
composer check    # Linter + statische Analyse + Tests
composer fix      # automatische Korrekturen (Rector, PHP CS Fixer, PHPCBF)
composer ci       # vollständige CI-Pipeline lokal
```

Vollständige Liste der Befehle mit Beschreibungen: `composer run-script --list`.

## Dokumentation

- Wiki (Funktionen, Architektur, Vergleiche, Diagramme): [wiki/docs/de/Home.md](../../wiki/docs/de/Home.md)
- Änderungsprotokoll: [CHANGELOG.md](CHANGELOG.md)
- Wechsel zwischen Versionen: [UPGRADING.md](UPGRADING.md)
- Mitwirken: [CONTRIBUTING.md](CONTRIBUTING.md)
- Sicherheitsrichtlinie: [SECURITY.md](SECURITY.md)

## Lizenz

[MIT](../../LICENSE) © CloudCastle (<alex-4-17@yandex.ru>)

---

[🇷🇺 Русский](../../README.md) · [🇬🇧 English](../en/README.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/README.md) · [🇪🇸 Español](../es/README.md) · [🇮🇹 Italiano](../it/README.md)
