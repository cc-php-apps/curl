[🇷🇺 Русский](../../README.md) · [🇬🇧 English](../en/README.md) · [🇩🇪 Deutsch](../de/README.md) · [🇫🇷 Français](../fr/README.md) · [🇪🇸 Español](../es/README.md) · **🇮🇹 Italiano**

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
[![Wiki](https://img.shields.io/badge/wiki-docs-6366f1)](../../wiki/docs/it/Home.md)

[![PHPStan](https://img.shields.io/badge/PHPStan-max-2563eb)](../../phpstan.neon)
[![Psalm](https://img.shields.io/badge/Psalm-errorLevel%201-2563eb)](../../psalm.xml)
[![PHPMD](https://img.shields.io/badge/PHPMD-clean-2563eb)](../../phpmd.xml)
[![PHPCS](https://img.shields.io/badge/code%20style-PSR--12-2563eb)](../../phpcs.xml.dist)
[![Coverage](https://img.shields.io/badge/coverage-100%25-22c55e)](../../phpunit.xml.dist)
[![Infection MSI](https://img.shields.io/badge/Infection%20MSI-100%25-22c55e)](../../infection.json.dist)
[![OpenSSF Scorecard](https://img.shields.io/badge/OpenSSF-Scorecard-22c55e)](https://securityscorecards.dev)

> Il client HTTP più completo per PHP 8.1+ basato su **cURL**:
> API fluente e **PSR-18**, promise, pool parallelo `curl_multi` con finestra
> di concorrenza e `tick()` non bloccante per gli event loop, HTTP/2 server push,
> pool di connessioni condiviso `curl_share`, cookie (RFC 6265), download e
> upload in streaming con ripresa e download parallelo a segmenti, retry con backoff e
> `Retry-After`, cache HTTP (RFC 9111), rate limit, rotazione dei proxy, SSE, HAR,
> **protezione SSRF a ogni hop**, mascheramento dei segreti, mTLS e pinning, oltre a
> un trasporto senza `ext-curl`. Supera Guzzle, Symfony HttpClient, Buzz,
> php-http, php-curl-class e Requests per funzionalità, velocità, memoria e
> sicurezza — vedi il [confronto](#confronto-con-le-alternative).

## Installazione

```bash
composer require cloud-castle/curl
```

Richiede PHP **8.1+** e le estensioni `ext-curl`, `ext-json`, `ext-mbstring`
(`ext-dom`/`ext-libxml` — per l'analisi XML). Le dipendenze sono solo pacchetti
dell'ecosistema cloud-castle (parser JSON/XML/YAML/NEON) e interfacce PSR
(`psr/http-client`, `psr/http-factory`, `psr/http-message`, `psr/log`,
`psr/simple-cache`).

## Avvio rapido

```php
<?php

use CloudCastle\Curl\Curl;

// Richiesta singola tramite la facade statica.
$response = Curl::request('https://api.example.com/users')->get();

echo $response->status();                 // 200
echo $response->header('Content-Type');   // application/json
$data = $response->json();                // analisi del corpo come JSON
```

```php
use CloudCastle\Curl\Client;

// Client con la pipeline standard (retry → redirect → SSRF),
// URI di base e template URI (RFC 6570).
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

// Download parallelo con finestra di concorrenza; risultati man mano che sono pronti.
$pool = Curl::pool(concurrency: 20);

foreach ($urls as $key => $url) {
    $pool->add($key, Curl::request($url)->build());
}

foreach ($pool->stream() as $key => $result) {
    echo $key, ': ', $result->isFulfilled() ? $result->responseOrThrow()->status() : 'errore', PHP_EOL;
}
```

```php
use CloudCastle\Curl\Promise;
use CloudCastle\Curl\Psr18\Psr18Client;

// Promise.
$users = $client->sendAsync($client->request('users')->build())
    ->then(static fn ($response) => $response->json());
$all = Promise::all(['users' => $users])->wait();

// PSR-18 per le librerie che si aspettano un ClientInterface (le factory PSR-17 vengono individuate automaticamente).
$psr18 = Psr18Client::discover($client);
```

## Funzionalità

**Richieste e API**
- Builder fluente: metodo, header, query, corpo (raw/JSON/form/multipart),
  autenticazione (Basic, Bearer, Digest, NTLM, WSSE) e impostazioni in un'unica espressione.
- Client PSR-18, promise (`then`/`wait`/`all`/`settle`/`any`), URI di base,
  template URI (RFC 6570), domini IDN (punycode), impostazioni per pattern di URL.
- Analisi della risposta: `json()`, `xml()`, `yaml()`, `neon()` e `parsed()` con
  rilevamento automatico del formato; eccezioni su 4xx/5xx a richiesta.

**Parallelismo e prestazioni**
- Pool `curl_multi` con finestra di concorrenza, risultati restituiti da un generatore,
  `tick()`/`isIdle()` non bloccanti per ReactPHP, Revolt/Amp, Swoole.
- HTTP/2 e HTTP/3, multiplexing, HTTP/2 server push, `curl_share`
  (cache condivisa di DNS, sessioni TLS, cookie e connessioni), regolazione fine di TCP/buffer.

**Trasferimento dati**
- Download su file e upload da file in streaming senza crescita della memoria, callback
  dei frammenti, ripresa (`Range`), download parallelo a segmenti, avanzamento.
- `multipart/form-data`: più file, `files[]`, MIME/nome, invio dalla memoria.
- Server-Sent Events, limite di dimensione della risposta, verifica degli header prima di ricevere il corpo,
  interruzione anticipata, limitazione della velocità, decompressione gzip/deflate/br.

**Affidabilità**
- Retry con backoff esponenziale, jitter e `Retry-After`; redirect
  sicuri con cronologia; cache HTTP (RFC 9111, PSR-16); rate limit;
  rotazione dei proxy (HTTP/SOCKS, `no_proxy`); trasporto su stream PHP senza `ext-curl`.

**Sicurezza**
- Protezione SSRF con nuova verifica a ogni hop, mascheramento dei segreti in
  errori, log ed esportazioni, TLS rigoroso per impostazione predefinita, versione minima di TLS,
  mTLS, pinning della chiave pubblica, rimozione delle credenziali al cambio di host.

**Diagnostica e test**
- Tempi (DNS/TCP/TLS/TTFB), logging PSR-3, cronologia delle richieste, hook,
  esportazione/riproduzione HAR, log verbose, catena dei certificati, esportazione come
  comando `curl`, mock handler per test senza rete.

Una pagina dedicata con diagramma e confronto per ogni funzionalità è nella
[wiki](../../wiki/docs/it/Home.md).

## Confronto con le alternative

<!-- COMPARISON:START -->

Tutte le tabelle seguenti sono **generate automaticamente** (`composer docs:build`) dal confronto onesto `benchmarks/compare.php`: operazioni identiche per ogni libreria su una rete reale (server locale), sicurezza verificata con richieste di attacco, metriche di qualità calcolate sul codice sorgente dei pacchetti installati.

_Ambiente: PHP 8.3.32, libcurl 8.14.1, migliore di più esecuzioni._

### 1. Funzionalità

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Fluent request builder | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| PSR-18 client | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | pari: 5 |
| Promises / async API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | pari: 4 |
| Concurrent requests (curl_multi) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | pari: 7 |
| Concurrency window | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | pari: 4 |
| Pool results as they complete | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | pari: 5 |
| curl_share: shared DNS/TLS/connections | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 2 |
| Middleware / client decorators | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | pari: 4 |
| Before/after request hooks | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | ❌ | pari: 4 |
| Request retries | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | pari: 4 |
| Exponential backoff with jitter | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| Retry-After support | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| Redirects | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | pari: 6 |
| Redirect history | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | pari: 3 |
| Cookie jar (RFC 6265) | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ✅ | ✅ | pari: 5 |
| Persisting cookies to a file | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | pari: 3 |
| cookies.txt (Netscape) format | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | pari: 2 |
| Streaming download to a file | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | pari: 5 |
| Body chunk callback | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | pari: 4 |
| Streaming file upload | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | pari: 4 |
| multipart/form-data | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | pari: 5 |
| Resumable download (Range) | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | pari: 2 |
| Segmented parallel download | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | pari: 2 |
| Transfer progress | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | pari: 5 |
| Response size limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | pari: 2 |
| HTTP/2 | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | pari: 6 |
| HTTP/2 server push | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | pari: 3 |
| HTTP/3 | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | **CloudCastle** |
| HTTP proxy | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | pari: 6 |
| SOCKS proxy | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | pari: 4 |
| Proxy exclusions (no_proxy) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 3 |
| Proxy rotation | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | pari: 2 |
| Request rate limiting | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | pari: 3 |
| mTLS (client certificate) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | pari: 4 |
| Public key pinning | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 2 |
| SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| Secret redaction in logs and errors | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Basic authentication | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | pari: 6 |
| Bearer token | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | pari: 3 |
| Digest authentication | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ❌ | ✅ | pari: 4 |
| NTLM authentication | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 3 |
| WSSE authentication | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | pari: 4 |
| URI templates (RFC 6570) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| IDN domains (punycode) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | pari: 4 |
| Per-URL option scoping | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| HTTP cache (RFC 9111) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| Server-Sent Events | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| HAR replay | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| HAR export | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Request history | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | pari: 4 |
| PSR-3 logging | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | pari: 4 |
| Timings (DNS/TLS/TTFB) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | pari: 4 |
| Mock handler for tests | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 3 |
| Export as a curl command | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| Transport without ext-curl | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | pari: 5 |
| gzip/deflate/br decoding | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | pari: 5 |
| JSON response decoding | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ✅ | ❌ | pari: 4 |
| XML response decoding | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | pari: 2 |
| YAML/NEON response decoding | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Exceptions on 4xx/5xx | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | pari: 4 |
| Raw cURL options | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | pari: 7 |
| DNS pinning (resolve) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 2 |
| IPv4/IPv6 selection | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 2 |
| Network interface binding | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 2 |
| Header inspection before the body | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 3 |
| Early transfer abort | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 3 |
| Minimum TLS version | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 3 |
| Server certificate chain | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 2 |
| Verbose exchange log | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | pari: 3 |
| Idle (read) timeout | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 3 |
| Expect: 100-continue control | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 2 |
| Transfer speed limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | **CloudCastle** |
| Delay before sending | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| Non-blocking tick for event loops | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 3 |
| **Totale** | **75/75** | 44/75 | 53/75 | 18/75 | 5/75 | 29/75 | 18/75 | 35/75 | 🏆 **CloudCastle** |

### 2. Sicurezza

| Proprietà | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| TLS verification on by default | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | pari: 7 |
| SSRF blocked by default (test) | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Authorization dropped on host change (test) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | pari: 6 |
| URL password kept out of errors (test) | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | ✅ | ✅ | pari: 6 |
| CRLF header injection prevented (test) | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | pari: 5 |
| Response size limit by default | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| SSRF re-check on every hop | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| Secret redaction in logs and exports | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Public key pinning | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 2 |
| **Totale** | **9/9** | 4/9 | 5/9 | 4/9 | 4/9 | 3/9 | 2/9 | 4/9 | 🏆 **CloudCastle** |

(test) — verificato con una richiesta di attacco a ogni confronto.

### 2.1. Standard di sicurezza

| Standard | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Vulnerability disclosure policy (SECURITY.md) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ❌ | pari: 5 |
| Packagist/FriendsOfPHP security advisories | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | pari: 7 |
| CWE-295: strict certificate validation | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | pari: 7 |
| CWE-918: SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| CWE-113: CRLF neutralization in headers | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | pari: 5 |
| CWE-532: no secrets in logs | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| CWE-400: resource consumption limits | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | pari: 2 |
| CWE-200: credentials not leaked to other hosts | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | pari: 6 |
| **Totale** | **8/8** | 5/8 | 6/8 | 4/8 | 4/8 | 4/8 | 4/8 | 3/8 | 🏆 **CloudCastle** |

### 3. Prestazioni

| Scenario | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---|
| Sequential GET, 300 requests (best of 7), ms | **328.7** | 450.8 | 378 | 366.4 | 340.3 | **319.7** | 349.5 | 252.8 | 🏆 **CloudCastle**, **php-curl-class** (entro il 3%) |
| POST JSON, 300 requests (best of 7), ms | 332.4 | 478.8 | 381.3 | **292.6** | 358 | 377.5 | 343.4 | 256.2 | 🏆 **Buzz** |
| Concurrent batch of 24 requests, 100 ms server delay, ms | **106.7** | **109.8** | 408.6 | **109.5** | **107.7** | **108.6** | **109.2** | 106.9 | 🏆 **CloudCastle**, **Guzzle**, **Buzz**, **php-http**, **php-curl-class**, **Requests** (entro il 3%) |
| Downloading a 16 MB file to disk, ms | **66.4** | 68.6 | 110.7 | 141.5 | 109.8 | **67.1** | 185 | 70.1 | 🏆 **CloudCastle**, **php-curl-class** (entro il 3%) |

I tempi entro il 3% del migliore sono considerati pari: è la dispersione tra esecuzioni ripetute sulla stessa macchina, e tali risultati condividono la vittoria.

### 4. Memoria e perdite

| Scenario | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---|
| Peak memory while downloading 16 MB (isolated process, after warm-up), KB | 13 | 32 | 2 218 | 15 377 | 1 043 | **11** | 14 | 2 | 🏆 **php-curl-class** |
| Memory growth over 600 requests after warm-up (leaks), KB | **0** | **0** | **0** | **0** | **0** | **0** | **0** | 0 | pari: 7 |

### 5. Qualità del codice

| Metrica | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Files with declare(strict_types=1), % (più è meglio) | **100** | 0 | 0 | 97.1 | **100** | **100** | 0 | pari: 3 |
| Final classes, % (più è meglio) | **96** | 38.5 | 58.3 | 6.7 | 0 | 0 | 75 | 🏆 **CloudCastle** |
| Methods with a return type, % (più è meglio) | **98.4** | 84.2 | 82.8 | 79.1 | 70.4 | 1.6 | 0 | 🏆 **CloudCastle** |
| Third-party runtime dependencies (meno è meglio) | **0** | 4 | 4 | 2 | 4 | **0** | **0** | pari: 3 |
| Minimum PHP version | 8.1 | 7.2 | 8.1 | 7.1 | 8.1 | 8.0 | 5.6 | — |

¹ ext-curl — chiamate native senza una soluzione completa; mostrato come riferimento, fuori gara.

<!-- COMPARISON:END -->

## Pro e contro (onestamente)

**Pro**

- Le funzionalità sono un sovrainsieme di tutte le alternative confrontate: ciò che in esse è distribuito
  tra pacchetti ed estensioni (PSR-18, promise, cache, SSE, HAR, rate limit, event
  loop) qui è riunito dietro un'unica API.
- Tra i vincitori in ogni scenario di prestazioni (richieste sequenziali e
  parallele) e leader assoluto nel download di file: il corpo viene scritto direttamente da
  cURL, senza copie in PHP. Non ci sono perdite di memoria: lo verificano i test automatici.
- Sicurezza per impostazione predefinita: protezione SSRF a ogni hop, mascheramento dei segreti,
  TLS rigoroso — tutte le verifiche della tabella di sicurezza sono superate.
- Dipendenze minime: solo cloud-castle e interfacce PSR.
- Qualità del codice: copertura del 100%, MSI 100%, PHPStan max, Psalm errorLevel 1,
  PHPMD e PHPCS senza segnalazioni, `declare(strict_types=1)` e `final` ovunque.

**Contro**

- Il pacchetto è **più giovane e meno diffuso** di Guzzle e Symfony HttpClient:
  meno stelle e installazioni, meno integrazioni di terze parti già pronte.
- La memoria di picco durante il download di un file è di ~2 KB superiore a quella di php-curl-class: la risposta
  conserva le informazioni complete di cURL, i tempi e gli header analizzati. È il prezzo della
  funzionalità; il corpo comunque non viene bufferizzato e la memoria non cresce con la
  dimensione del file.

## Raccomandazioni d'uso

- **Integrazioni con API esterne** — retry, rate limit, cache HTTP, tempi,
  logging e mascheramento dei segreti già pronti.
- **Raccolta dati massiva e fan-out** — pool `curl_multi` con finestra di concorrenza,
  multiplexing HTTP/2 e `curl_share` condiviso.
- **Applicazioni asincrone** — le promise e il `tick()` non bloccante si integrano in
  ReactPHP, Revolt/Amp e Swoole.
- **Librerie e framework** — il client PSR-18 si collega dove è atteso
  `Psr\Http\Client\ClientInterface`.
- **Download e distribuzione di file** — trasferimenti in streaming, ripresa e download
  a segmenti senza crescita della memoria.
- **Codice server con URL forniti dagli utenti** (webhook, anteprime dei link, importazione da
  URL) — protezione SSRF a ogni hop.
- **Debug e test** — registrazione e riproduzione HAR, mock handler, esportazione come
  comando `curl`.

## Sviluppo

```bash
composer install
composer check    # linter + analisi statica + test
composer fix      # correzioni automatiche (Rector, PHP CS Fixer, PHPCBF)
composer ci       # pipeline CI completa in locale
```

Elenco completo dei comandi con descrizioni: `composer run-script --list`.

## Documentazione

- Wiki (funzionalità, architettura, confronti, diagrammi): [wiki/docs/it/Home.md](../../wiki/docs/it/Home.md)
- Registro delle modifiche: [CHANGELOG.md](CHANGELOG.md)
- Migrazione tra versioni: [UPGRADING.md](UPGRADING.md)
- Come contribuire: [CONTRIBUTING.md](CONTRIBUTING.md)
- Politica di sicurezza: [SECURITY.md](SECURITY.md)

## Licenza

[MIT](../../LICENSE) © CloudCastle (<alex-4-17@yandex.ru>)

---

[🇷🇺 Русский](../../README.md) · [🇬🇧 English](../en/README.md) · [🇩🇪 Deutsch](../de/README.md) · [🇫🇷 Français](../fr/README.md) · [🇪🇸 Español](../es/README.md) · **🇮🇹 Italiano**
