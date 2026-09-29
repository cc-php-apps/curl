[🇷🇺 Русский](../ru/Quick-start.md) · [🇬🇧 English](../en/Quick-start.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Quick-start.md) · [🇪🇸 Español](../es/Quick-start.md) · [🇮🇹 Italiano](../it/Quick-start.md)

# Schnellstart

## Installation

```bash
composer require cloud-castle/curl
```

Voraussetzungen: PHP 8.1+, `ext-curl`, `ext-json`, `ext-dom`/`ext-libxml` (zum
Parsen von XML). Zusammen mit dem Paket werden die Parser des
cloud-castle-Ökosystems (`parser-json`/`xml`/`yaml`/`neon`) installiert — sie
dienen zum Parsen des Antwort-Bodys.

## Erste Anfrage

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://api.example.com/status')->get();

echo $response->status();      // 200
echo $response;                // roher Antwort-Body (Response ist Stringable)
$data = $response->json();     // Array aus JSON
$auto = $response->parsed();   // automatisches Parsen nach Content-Type (JSON/XML/YAML/NEON) oder String
```

Der Body lässt sich explizit parsen: `json()`, `xml()`, `yaml()`, `neon()` —
oder man überlässt das Format der automatischen Erkennung über `parsed()`.
Mehr dazu — [Parsen der Antwort](Feature-Parsing.md).

## Methoden und Body

```php
$response = Curl::request('https://api.example.com/users')
    ->withHeader('Accept', 'application/json')
    ->withJson(['name' => 'Ада', 'role' => 'admin'])
    ->post();
```

Verfügbar sind `get`, `post`, `put`, `patch`, `delete`, `head`, `options`.

## Authentifizierung

```php
Curl::request($url)->withBearerToken('token')->get();
Curl::request($url)->withBasicAuth('user', 'pass')->get();
```

## Wiederholungen, Timeouts, Weiterleitungen

```php
Curl::request($url)
    ->withTimeout(5.0)
    ->withRetries(3)             // exponentieller Backoff + Retry-After
    ->withRedirects(5)           // erneute SSRF-Prüfung bei jedem Hop
    ->get();
```

## Paralleler Pool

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

## Streaming-Download in eine Datei

```php
Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')   // der Body wird nicht im Speicher gepuffert
    ->withResumeFrom(1024)       // Fortsetzung ab Byte 1024
    ->withProgress(function (int $total, int $done): void {
        // Fortschrittsanzeige
    })
    ->get();
```

## Senden von Dateien

```php
Curl::request('https://api.example.com/upload')
    ->withMultipart(
        ['title' => 'Bericht'],              // Textfelder
        ['document' => '/path/report.pdf']   // Datei (auch als Liste möglich — files[])
    )
    ->post();
```

Mehr dazu — [Datei-Upload](Feature-Uploads.md): mehrere Dateien, MIME-Typ und
Name, Senden aus dem Speicher, Streaming-Upload großer Dateien.

## Weiter

- [Funktionen](Features.md) — eine Seite pro Funktion
- [Vergleich mit Alternativen](Comparison.md)
- [Architektur](Architecture.md)
- [Tests und Qualität](Testing.md)

---

[🇷🇺 Русский](../ru/Quick-start.md) · [🇬🇧 English](../en/Quick-start.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Quick-start.md) · [🇪🇸 Español](../es/Quick-start.md) · [🇮🇹 Italiano](../it/Quick-start.md)
