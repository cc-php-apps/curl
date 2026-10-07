[🇷🇺 Русский](../ru/Quick-start.md) · [🇬🇧 English](../en/Quick-start.md) · [🇩🇪 Deutsch](../de/Quick-start.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Quick-start.md) · [🇮🇹 Italiano](../it/Quick-start.md)

# Démarrage rapide

## Installation

```bash
composer require cloud-castle/curl
```

Prérequis : PHP 8.1+, `ext-curl`, `ext-json`, `ext-dom`/`ext-libxml` (pour l'analyse
XML). Les analyseurs de l'écosystème cloud-castle
(`parser-json`/`xml`/`yaml`/`neon`) sont installés avec le paquet — ils servent à analyser le corps de la réponse.

## Première requête

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://api.example.com/status')->get();

echo $response->status();      // 200
echo $response;                // corps brut de la réponse (Response est Stringable)
$data = $response->json();     // tableau issu du JSON
$auto = $response->parsed();   // analyse automatique selon Content-Type (JSON/XML/YAML/NEON) ou chaîne
```

Le corps peut être analysé explicitement : `json()`, `xml()`, `yaml()`, `neon()` — ou confier
le format à la détection automatique via `parsed()`. En savoir plus : [Analyse de la réponse](Feature-Parsing.md).

## Méthodes et corps

```php
$response = Curl::request('https://api.example.com/users')
    ->withHeader('Accept', 'application/json')
    ->withJson(['name' => 'Ada', 'role' => 'admin'])
    ->post();
```

Méthodes disponibles : `get`, `post`, `put`, `patch`, `delete`, `head`, `options`.

## Authentification

```php
Curl::request($url)->withBearerToken('jeton')->get();
Curl::request($url)->withBasicAuth('user', 'pass')->get();
```

## Nouvelles tentatives, délais d'expiration, redirections

```php
Curl::request($url)
    ->withTimeout(5.0)
    ->withRetries(3)             // backoff exponentiel + Retry-After
    ->withRedirects(5)           // nouvelle vérification SSRF à chaque saut
    ->get();
```

## Pool parallèle

```php
use CloudCastle\Curl\Curl;

$pool = Curl::pool(concurrency: 20);
$pool->add('a', Curl::request('https://a.example')->build());
$pool->add('b', Curl::request('https://b.example')->build());

foreach ($pool->send() as $key => $result) {
    if ($result->isFulfilled()) {
        echo $key, ': ', $result->responseOrThrow()->status(), PHP_EOL;
    }
}
```

## Téléchargement en flux vers un fichier

```php
Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')   // le corps n'est pas mis en mémoire tampon
    ->withResumeFrom(1024)       // reprise à partir de l'octet 1024
    ->withProgress(function (int $total, int $done): void {
        // indicateur de progression
    })
    ->get();
```

## Envoi de fichiers

```php
Curl::request('https://api.example.com/upload')
    ->withMultipart(
        ['title' => 'Rapport'],              // champs texte
        ['document' => '/path/report.pdf']   // fichier (une liste est possible — files[])
    )
    ->post();
```

En savoir plus : [Envoi de fichiers](Feature-Uploads.md) — plusieurs fichiers, type MIME et
nom, envoi depuis la mémoire, envoi en flux de gros fichiers.

## Pour aller plus loin

- [Fonctionnalités](Features.md) — une page par fonctionnalité
- [Comparaison avec les alternatives](Comparison.md)
- [Architecture](Architecture.md)
- [Tests et qualité](Testing.md)

---

[🇷🇺 Русский](../ru/Quick-start.md) · [🇬🇧 English](../en/Quick-start.md) · [🇩🇪 Deutsch](../de/Quick-start.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Quick-start.md) · [🇮🇹 Italiano](../it/Quick-start.md)
