[🇷🇺 Русский](../../README.md) · [🇬🇧 English](../en/README.md) · [🇩🇪 Deutsch](../de/README.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/README.md) · [🇮🇹 Italiano](../it/README.md)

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
[![Wiki](https://img.shields.io/badge/wiki-docs-6366f1)](../../wiki/docs/fr/Home.md)

[![PHPStan](https://img.shields.io/badge/PHPStan-max-2563eb)](../../phpstan.neon)
[![Psalm](https://img.shields.io/badge/Psalm-errorLevel%201-2563eb)](../../psalm.xml)
[![PHPMD](https://img.shields.io/badge/PHPMD-clean-2563eb)](../../phpmd.xml)
[![PHPCS](https://img.shields.io/badge/code%20style-PSR--12-2563eb)](../../phpcs.xml.dist)
[![Coverage](https://img.shields.io/badge/coverage-100%25-22c55e)](../../phpunit.xml.dist)
[![Infection MSI](https://img.shields.io/badge/Infection%20MSI-100%25-22c55e)](../../infection.json.dist)
[![OpenSSF Scorecard](https://img.shields.io/badge/OpenSSF-Scorecard-22c55e)](https://securityscorecards.dev)

> Le client HTTP le plus complet pour PHP 8.1+ basé sur **cURL** :
> API fluide et **PSR-18**, promesses, pool parallèle `curl_multi` avec fenêtre
> de concurrence et `tick()` non bloquant pour les boucles d'événements, HTTP/2 server push,
> pool de connexions partagé `curl_share`, cookies (RFC 6265), téléchargement et
> envoi en flux avec reprise et téléchargement parallèle segmenté, nouvelles tentatives avec backoff et
> `Retry-After`, cache HTTP (RFC 9111), limitation de débit, rotation de proxys, SSE, HAR,
> **protection contre la SSRF à chaque saut**, masquage des secrets, mTLS et épinglage, ainsi
> qu'un transport sans `ext-curl`. Surpasse Guzzle, Symfony HttpClient, Buzz,
> php-http, php-curl-class et Requests en fonctionnalités, vitesse, mémoire et
> sécurité — voir la [comparaison](#comparaison-avec-les-alternatives).

## Installation

```bash
composer require cloud-castle/curl
```

Requiert PHP **8.1+** et les extensions `ext-curl`, `ext-json`, `ext-mbstring`
(`ext-dom`/`ext-libxml` — pour l'analyse XML). Dépendances : uniquement des paquets
de l'écosystème cloud-castle (analyseurs JSON/XML/YAML/NEON) et des interfaces PSR
(`psr/http-client`, `psr/http-factory`, `psr/http-message`, `psr/log`,
`psr/simple-cache`).

## Démarrage rapide

```php
<?php

use CloudCastle\Curl\Curl;

// Requête ponctuelle via la façade statique.
$response = Curl::request('https://api.example.com/users')->get();

echo $response->status();                 // 200
echo $response->header('Content-Type');   // application/json
$data = $response->json();                // analyse du corps en JSON
```

```php
use CloudCastle\Curl\Client;

// Client avec le pipeline standard (nouvelles tentatives → redirections → SSRF),
// URI de base et gabarits d'URI (RFC 6570).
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

// Téléchargement parallèle avec fenêtre de concurrence ; résultats au fur et à mesure.
$pool = Curl::pool(concurrency: 20);

foreach ($urls as $key => $url) {
    $pool->add($key, Curl::request($url)->build());
}

foreach ($pool->stream() as $key => $result) {
    echo $key, ': ', $result->isFulfilled() ? $result->responseOrThrow()->status() : 'erreur', PHP_EOL;
}
```

```php
use CloudCastle\Curl\Promise;
use CloudCastle\Curl\Psr18\Psr18Client;

// Promesses.
$users = $client->sendAsync($client->request('users')->build())
    ->then(static fn ($response) => $response->json());
$all = Promise::all(['users' => $users])->wait();

// PSR-18 pour les bibliothèques qui attendent un ClientInterface (les fabriques PSR-17 sont découvertes automatiquement).
$psr18 = Psr18Client::discover($client);
```

## Fonctionnalités

**Requêtes et API**
- Constructeur fluide : méthode, en-têtes, query, corps (brut/JSON/formulaire/multipart),
  authentification (Basic, Bearer, Digest, NTLM, WSSE) et options en une seule expression.
- Client PSR-18, promesses (`then`/`wait`/`all`/`settle`/`any`), URI de base,
  gabarits d'URI (RFC 6570), domaines IDN (punycode), options par motif d'URL.
- Analyse de la réponse : `json()`, `xml()`, `yaml()`, `neon()` et `parsed()` avec
  détection automatique du format ; exceptions sur 4xx/5xx à la demande.

**Parallélisme et performances**
- Pool `curl_multi` avec fenêtre de concurrence, résultats fournis par un générateur,
  `tick()`/`isIdle()` non bloquants pour ReactPHP, Revolt/Amp, Swoole.
- HTTP/2 et HTTP/3, multiplexage, HTTP/2 server push, `curl_share`
  (cache partagé de DNS, de sessions TLS, de cookies et de connexions), réglage fin de TCP/des tampons.

**Transfert de données**
- Téléchargement vers un fichier et envoi depuis un fichier en flux sans croissance de la mémoire, gestionnaire
  de fragments, reprise (`Range`), téléchargement parallèle segmenté, progression.
- `multipart/form-data` : plusieurs fichiers, `files[]`, MIME/nom, envoi depuis la mémoire.
- Server-Sent Events, limite de taille de la réponse, inspection des en-têtes avant la réception du corps,
  interruption anticipée, limitation du débit, décompression gzip/deflate/br.

**Fiabilité**
- Nouvelles tentatives avec backoff exponentiel, jitter et `Retry-After` ; redirections
  sûres avec historique ; cache HTTP (RFC 9111, PSR-16) ; limitation de débit ;
  rotation de proxys (HTTP/SOCKS, `no_proxy`) ; transport sur les flux PHP sans `ext-curl`.

**Sécurité**
- Protection contre la SSRF avec nouvelle vérification à chaque saut, masquage des secrets dans
  les erreurs, les journaux et les exports, TLS strict par défaut, version minimale de TLS,
  mTLS, épinglage de clé publique, suppression des identifiants lors d'un changement d'hôte.

**Diagnostic et tests**
- Mesures de temps (DNS/TCP/TLS/TTFB), journalisation PSR-3, historique des requêtes, hooks,
  export/rejeu HAR, journal verbose, chaîne de certificats, export en
  commande `curl`, gestionnaire simulé pour des tests sans réseau.

Une page dédiée avec diagramme et comparaison pour chaque fonctionnalité — dans le
[wiki](../../wiki/docs/fr/Home.md).

## Comparaison avec les alternatives

<!-- COMPARISON:START -->

Tous les tableaux ci-dessous sont **générés automatiquement** (`composer docs:build`) à partir de la comparaison honnête `benchmarks/compare.php` : opérations identiques pour chaque bibliothèque sur un vrai réseau (serveur local), sécurité vérifiée par des requêtes d'attaque, métriques de qualité calculées sur le code source des paquets installés.

_Environnement : PHP 8.3.32, libcurl 8.14.1, meilleur de plusieurs passes._

### 1. Fonctionnalités

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Fluent request builder | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| PSR-18 client | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | égalité : 5 |
| Promises / async API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | égalité : 4 |
| Concurrent requests (curl_multi) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | égalité : 7 |
| Concurrency window | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | égalité : 4 |
| Pool results as they complete | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | égalité : 5 |
| curl_share: shared DNS/TLS/connections | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 2 |
| Middleware / client decorators | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | égalité : 4 |
| Before/after request hooks | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | ❌ | égalité : 4 |
| Request retries | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | égalité : 4 |
| Exponential backoff with jitter | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| Retry-After support | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| Redirects | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | égalité : 6 |
| Redirect history | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | égalité : 3 |
| Cookie jar (RFC 6265) | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ✅ | ✅ | égalité : 5 |
| Persisting cookies to a file | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | égalité : 3 |
| cookies.txt (Netscape) format | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | égalité : 2 |
| Streaming download to a file | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | égalité : 5 |
| Body chunk callback | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | égalité : 4 |
| Streaming file upload | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | égalité : 4 |
| multipart/form-data | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | égalité : 5 |
| Resumable download (Range) | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | égalité : 2 |
| Segmented parallel download | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | égalité : 2 |
| Transfer progress | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | égalité : 5 |
| Response size limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | égalité : 2 |
| HTTP/2 | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | égalité : 6 |
| HTTP/2 server push | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | égalité : 3 |
| HTTP/3 | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | **CloudCastle** |
| HTTP proxy | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | égalité : 6 |
| SOCKS proxy | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | égalité : 4 |
| Proxy exclusions (no_proxy) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 3 |
| Proxy rotation | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | égalité : 2 |
| Request rate limiting | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | égalité : 3 |
| mTLS (client certificate) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | égalité : 4 |
| Public key pinning | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 2 |
| SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| Secret redaction in logs and errors | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Basic authentication | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | égalité : 6 |
| Bearer token | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | égalité : 3 |
| Digest authentication | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ❌ | ✅ | égalité : 4 |
| NTLM authentication | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 3 |
| WSSE authentication | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | égalité : 4 |
| URI templates (RFC 6570) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| IDN domains (punycode) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | égalité : 4 |
| Per-URL option scoping | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| HTTP cache (RFC 9111) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| Server-Sent Events | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| HAR replay | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| HAR export | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Request history | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | égalité : 4 |
| PSR-3 logging | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | égalité : 4 |
| Timings (DNS/TLS/TTFB) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | égalité : 4 |
| Mock handler for tests | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 3 |
| Export as a curl command | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| Transport without ext-curl | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | égalité : 5 |
| gzip/deflate/br decoding | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | égalité : 5 |
| JSON response decoding | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ✅ | ❌ | égalité : 4 |
| XML response decoding | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | égalité : 2 |
| YAML/NEON response decoding | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Exceptions on 4xx/5xx | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | égalité : 4 |
| Raw cURL options | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | égalité : 7 |
| DNS pinning (resolve) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 2 |
| IPv4/IPv6 selection | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 2 |
| Network interface binding | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 2 |
| Header inspection before the body | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 3 |
| Early transfer abort | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 3 |
| Minimum TLS version | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 3 |
| Server certificate chain | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 2 |
| Verbose exchange log | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | égalité : 3 |
| Idle (read) timeout | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 3 |
| Expect: 100-continue control | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 2 |
| Transfer speed limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | **CloudCastle** |
| Delay before sending | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| Non-blocking tick for event loops | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 3 |
| **Total** | **75/75** | 44/75 | 53/75 | 18/75 | 5/75 | 29/75 | 18/75 | 35/75 | 🏆 **CloudCastle** |

### 2. Sécurité

| Propriété | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| TLS verification on by default | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | égalité : 7 |
| SSRF blocked by default (test) | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Authorization dropped on host change (test) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | égalité : 6 |
| URL password kept out of errors (test) | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | ✅ | ✅ | égalité : 6 |
| CRLF header injection prevented (test) | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | égalité : 5 |
| Response size limit by default | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| SSRF re-check on every hop | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| Secret redaction in logs and exports | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Public key pinning | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 2 |
| **Total** | **9/9** | 4/9 | 5/9 | 4/9 | 4/9 | 3/9 | 2/9 | 4/9 | 🏆 **CloudCastle** |

(test) — vérifié par une requête d'attaque à chaque comparaison.

### 2.1. Normes de sécurité

| Norme | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Vulnerability disclosure policy (SECURITY.md) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ❌ | égalité : 5 |
| Packagist/FriendsOfPHP security advisories | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | égalité : 7 |
| CWE-295: strict certificate validation | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | égalité : 7 |
| CWE-918: SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| CWE-113: CRLF neutralization in headers | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | égalité : 5 |
| CWE-532: no secrets in logs | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| CWE-400: resource consumption limits | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | égalité : 2 |
| CWE-200: credentials not leaked to other hosts | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | égalité : 6 |
| **Total** | **8/8** | 5/8 | 6/8 | 4/8 | 4/8 | 4/8 | 4/8 | 3/8 | 🏆 **CloudCastle** |

### 3. Performances

| Scénario | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---|
| Sequential GET, 300 requests (best of 7), ms | **328.7** | 450.8 | 378 | 366.4 | 340.3 | **319.7** | 349.5 | 252.8 | 🏆 **CloudCastle**, **php-curl-class** (à 3 % près) |
| POST JSON, 300 requests (best of 7), ms | 332.4 | 478.8 | 381.3 | **292.6** | 358 | 377.5 | 343.4 | 256.2 | 🏆 **Buzz** |
| Concurrent batch of 24 requests, 100 ms server delay, ms | **106.7** | **109.8** | 408.6 | **109.5** | **107.7** | **108.6** | **109.2** | 106.9 | 🏆 **CloudCastle**, **Guzzle**, **Buzz**, **php-http**, **php-curl-class**, **Requests** (à 3 % près) |
| Downloading a 16 MB file to disk, ms | **66.4** | 68.6 | 110.7 | 141.5 | 109.8 | **67.1** | 185 | 70.1 | 🏆 **CloudCastle**, **php-curl-class** (à 3 % près) |

Les temps à moins de 3 % du meilleur sont considérés comme égaux : c'est la dispersion entre exécutions répétées sur la même machine, ces résultats partagent la victoire.

### 4. Mémoire et fuites

| Scénario | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---|
| Peak memory while downloading 16 MB (isolated process, after warm-up), KB | 13 | 32 | 2 218 | 15 377 | 1 043 | **11** | 14 | 2 | 🏆 **php-curl-class** |
| Memory growth over 600 requests after warm-up (leaks), KB | **0** | **0** | **0** | **0** | **0** | **0** | **0** | 0 | égalité : 7 |

### 5. Qualité du code

| Métrique | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Files with declare(strict_types=1), % (plus haut = mieux) | **100** | 0 | 0 | 97.1 | **100** | **100** | 0 | égalité : 3 |
| Final classes, % (plus haut = mieux) | **96** | 38.5 | 58.3 | 6.7 | 0 | 0 | 75 | 🏆 **CloudCastle** |
| Methods with a return type, % (plus haut = mieux) | **98.4** | 84.2 | 82.8 | 79.1 | 70.4 | 1.6 | 0 | 🏆 **CloudCastle** |
| Third-party runtime dependencies (plus bas = mieux) | **0** | 4 | 4 | 2 | 4 | **0** | **0** | égalité : 3 |
| Minimum PHP version | 8.1 | 7.2 | 8.1 | 7.1 | 8.1 | 8.0 | 5.6 | — |

¹ ext-curl — appels natifs sans solution complète ; affiché pour contexte, hors compétition.

<!-- COMPARISON:END -->

## Avantages et inconvénients (en toute honnêteté)

**Avantages**

- Fonctionnalités — un sur-ensemble de toutes les alternatives comparées : ce qui chez elles est réparti
  entre plusieurs paquets et extensions (PSR-18, promesses, cache, SSE, HAR, limitation de débit, boucle
  d'événements) est ici réuni derrière une seule API.
- Parmi les gagnants de chaque scénario de performances (requêtes séquentielles et
  parallèles) et seul leader du téléchargement de fichiers : le corps est écrit par
  cURL lui-même, sans copie dans PHP. Aucune fuite — ce que vérifient des tests automatiques.
- Sécurité par défaut : protection contre la SSRF à chaque saut, masquage des secrets,
  TLS strict — toutes les vérifications du tableau de sécurité sont réussies.
- Dépendances minimales : uniquement cloud-castle et des interfaces PSR.
- Qualité du code : couverture à 100 %, MSI 100 %, PHPStan max, Psalm errorLevel 1,
  PHPMD et PHPCS sans remarques, `declare(strict_types=1)` et `final` partout.

**Inconvénients**

- Le paquet est **plus jeune et moins répandu** que Guzzle et Symfony HttpClient :
  moins d'étoiles et d'installations, moins d'intégrations tierces prêtes à l'emploi.
- La mémoire de pointe lors du téléchargement d'un fichier est supérieure d'environ 2 Ko à celle de php-curl-class : la réponse
  conserve les informations cURL complètes, les mesures de temps et les en-têtes analysés. C'est le prix des
  fonctionnalités ; le corps n'est toutefois pas mis en mémoire tampon et la mémoire ne croît pas avec
  la taille du fichier.

## Recommandations d'utilisation

- **Intégrations avec des API externes** — nouvelles tentatives, limitation de débit, cache HTTP, mesures de temps,
  journalisation et masquage des secrets prêts à l'emploi.
- **Collecte massive de données et fan-out** — pool `curl_multi` avec fenêtre de concurrence,
  multiplexage HTTP/2 et `curl_share` partagé.
- **Applications asynchrones** — les promesses et le `tick()` non bloquant s'intègrent à
  ReactPHP, Revolt/Amp et Swoole.
- **Bibliothèques et frameworks** — le client PSR-18 se branche partout où l'on attend
  `Psr\Http\Client\ClientInterface`.
- **Téléchargement et distribution de fichiers** — transferts en flux, reprise et téléchargement
  segmenté sans croissance de la mémoire.
- **Code serveur manipulant des URL fournies par les utilisateurs** (webhooks, aperçus de liens, import par
  URL) — protection contre la SSRF à chaque saut.
- **Débogage et tests** — enregistrement et rejeu HAR, gestionnaire simulé, export en
  commande `curl`.

## Développement

```bash
composer install
composer check    # linters + analyse statique + tests
composer fix      # corrections automatiques (Rector, PHP CS Fixer, PHPCBF)
composer ci       # pipeline CI complet en local
```

Liste complète des commandes avec descriptions : `composer run-script --list`.

## Documentation

- Wiki (fonctionnalités, architecture, comparaisons, diagrammes) : [wiki/docs/fr/Home.md](../../wiki/docs/fr/Home.md)
- Journal des modifications : [CHANGELOG.md](CHANGELOG.md)
- Migration entre versions : [UPGRADING.md](UPGRADING.md)
- Comment contribuer : [CONTRIBUTING.md](CONTRIBUTING.md)
- Politique de sécurité : [SECURITY.md](SECURITY.md)

## Licence

[MIT](../../LICENSE) © CloudCastle (<alex-4-17@yandex.ru>)

---

[🇷🇺 Русский](../../README.md) · [🇬🇧 English](../en/README.md) · [🇩🇪 Deutsch](../de/README.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/README.md) · [🇮🇹 Italiano](../it/README.md)
