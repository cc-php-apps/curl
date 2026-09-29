[🇷🇺 Русский](../ru/Quick-start.md) · [🇬🇧 English](../en/Quick-start.md) · [🇩🇪 Deutsch](../de/Quick-start.md) · [🇫🇷 Français](../fr/Quick-start.md) · [🇪🇸 Español](../es/Quick-start.md) · **🇮🇹 Italiano**

# Avvio rapido

## Installazione

```bash
composer require cloud-castle/curl
```

Requisiti: PHP 8.1+, `ext-curl`, `ext-json`, `ext-dom`/`ext-libxml` (per l'analisi
XML). Insieme al pacchetto vengono installati i parser dell'ecosistema cloud-castle
(`parser-json`/`xml`/`yaml`/`neon`) — sono usati per l'analisi del corpo della risposta.

## Prima richiesta

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://api.example.com/status')->get();

echo $response->status();      // 200
echo $response;                // corpo grezzo della risposta (Response è Stringable)
$data = $response->json();     // array da JSON
$auto = $response->parsed();   // analisi automatica in base a Content-Type (JSON/XML/YAML/NEON) oppure stringa
```

Il corpo può essere analizzato esplicitamente: `json()`, `xml()`, `yaml()`, `neon()` — oppure si può affidare
il formato al rilevamento automatico tramite `parsed()`. Dettagli — [Analisi della risposta](Feature-Parsing.md).

## Metodi e corpo

```php
$response = Curl::request('https://api.example.com/users')
    ->withHeader('Accept', 'application/json')
    ->withJson(['name' => 'Ada', 'role' => 'admin'])
    ->post();
```

Sono disponibili `get`, `post`, `put`, `patch`, `delete`, `head`, `options`.

## Autenticazione

```php
Curl::request($url)->withBearerToken('token')->get();
Curl::request($url)->withBasicAuth('user', 'pass')->get();
```

## Retry, timeout, redirect

```php
Curl::request($url)
    ->withTimeout(5.0)
    ->withRetries(3)             // backoff esponenziale + Retry-After
    ->withRedirects(5)           // nuova verifica SSRF a ogni hop
    ->get();
```

## Pool parallelo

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

## Download in streaming su file

```php
Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')   // il corpo non viene bufferizzato in memoria
    ->withResumeFrom(1024)       // ripresa dal byte 1024
    ->withProgress(function (int $total, int $done): void {
        // indicatore di avanzamento
    })
    ->get();
```

## Invio di file

```php
Curl::request('https://api.example.com/upload')
    ->withMultipart(
        ['title' => 'Report'],               // campi di testo
        ['document' => '/path/report.pdf']   // file (può essere un elenco — files[])
    )
    ->post();
```

Dettagli — [Upload di file](Feature-Uploads.md): più file, tipo MIME e
nome, invio dalla memoria, upload in streaming di file di grandi dimensioni.

## Passi successivi

- [Funzionalità](Features.md) — una pagina per ogni funzionalità
- [Confronto con le alternative](Comparison.md)
- [Architettura](Architecture.md)
- [Test e qualità](Testing.md)

---

[🇷🇺 Русский](../ru/Quick-start.md) · [🇬🇧 English](../en/Quick-start.md) · [🇩🇪 Deutsch](../de/Quick-start.md) · [🇫🇷 Français](../fr/Quick-start.md) · [🇪🇸 Español](../es/Quick-start.md) · **🇮🇹 Italiano**
