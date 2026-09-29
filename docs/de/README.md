[🇷🇺 Русский](../../README.md) · [🇬🇧 English](../en/README.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/README.md) · [🇪🇸 Español](../es/README.md) · [🇮🇹 Italiano](../it/README.md)

<p align="center">
  <img src="../../assets/banner.svg" alt="CloudCastle Curl" width="100%">
</p>

# CloudCastle Curl

> Production-ready PHP 8.1+ package (CloudCastle Curl).

> **Hinweis:** Diese README wird auf Russisch gepflegt und während der Entwicklung aktualisiert.
> Die aktuelle, maßgebliche Version finden Sie im [russischen Original](../../README.md).

## Vergleich mit Alternativen

<!-- COMPARISON:START -->

Alle Tabellen unten werden **automatisch erzeugt** (`composer docs:build`) aus dem ehrlichen Vergleichslauf `benchmarks/compare.php`: identische Operationen für alle Bibliotheken über ein echtes Netzwerk (lokaler Server), Sicherheit per Angriffsanfragen geprüft, Qualitätsmetriken aus dem Quellcode der installierten Pakete berechnet.

_Umgebung: PHP 8.3.35, libcurl 8.5.0, bestes Ergebnis mehrerer Läufe._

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
| Sequential GET, 300 requests (best of 7), ms | **137.3** | 174.1 | 158.3 | 140.5 | 143.3 | **134.4** | 157.8 | 106.5 | 🏆 **CloudCastle**, **php-curl-class** (innerhalb von 3 %) |
| POST JSON, 300 requests (best of 7), ms | **142.4** | 188.3 | 163 | **142.3** | 150.1 | 155.5 | 162.3 | 112 | 🏆 **CloudCastle**, **Buzz** (innerhalb von 3 %) |
| Concurrent batch of 24 requests, 100 ms server delay, ms | **101.9** | **103.7** | 404 | **104.2** | **102.2** | **104.6** | **104** | 103.4 | 🏆 **CloudCastle**, **Guzzle**, **Buzz**, **php-http**, **php-curl-class**, **Requests** (innerhalb von 3 %) |
| Downloading a 16 MB file to disk, ms | **26.7** | 27.7 | 58.8 | 57.7 | 38.1 | 30.2 | 86 | 31 | 🏆 **CloudCastle** |

Zeiten innerhalb von 3 % des besten Werts gelten als gleich: Das ist die Streuung wiederholter Läufe auf derselben Maschine, solche Ergebnisse teilen sich den Sieg.

### 4. Speicher und Lecks

| Szenario | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---|
| Peak memory while downloading 16 MB (isolated process, after warm-up), KB | 13 | 32 | 2 448 | 15 377 | 1 035 | **11** | 14 | 2 | 🏆 **php-curl-class** |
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

---

[🇷🇺 Русский](../../README.md) · [🇬🇧 English](../en/README.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/README.md) · [🇪🇸 Español](../es/README.md) · [🇮🇹 Italiano](../it/README.md)
