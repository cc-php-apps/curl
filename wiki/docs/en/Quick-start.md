[🇷🇺 Русский](../ru/Quick-start.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Quick-start.md) · [🇫🇷 Français](../fr/Quick-start.md) · [🇪🇸 Español](../es/Quick-start.md) · [🇮🇹 Italiano](../it/Quick-start.md)

# Quick start

## Installation

```bash
composer require cloud-castle/curl
```

Requirements: PHP 8.1+, `ext-curl`, `ext-json`, `ext-dom`/`ext-libxml` (for XML
parsing). The cloud-castle ecosystem parsers (`parser-json`/`xml`/`yaml`/`neon`)
are installed together with the package — they are used to parse the response body.

## First request

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://api.example.com/status')->get();

echo $response->status();      // 200
echo $response;                // raw response body (Response is Stringable)
$data = $response->json();     // array from JSON
$auto = $response->parsed();   // auto-parsing by Content-Type (JSON/XML/YAML/NEON) or a string
```

The body can be parsed explicitly: `json()`, `xml()`, `yaml()`, `neon()` — or you can leave
the format to automatic detection via `parsed()`. More in [Response parsing](Feature-Parsing.md).

## Methods and body

```php
$response = Curl::request('https://api.example.com/users')
    ->withHeader('Accept', 'application/json')
    ->withJson(['name' => 'Ada', 'role' => 'admin'])
    ->post();
```

Available: `get`, `post`, `put`, `patch`, `delete`, `head`, `options`.

## Authentication

```php
Curl::request($url)->withBearerToken('token')->get();
Curl::request($url)->withBasicAuth('user', 'pass')->get();
```

## Retries, timeouts, redirects

```php
Curl::request($url)
    ->withTimeout(5.0)
    ->withRetries(3)             // exponential backoff + Retry-After
    ->withRedirects(5)           // SSRF re-check on every hop
    ->get();
```

## Concurrent pool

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

## Streaming download to a file

```php
Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')   // the body is not buffered in memory
    ->withResumeFrom(1024)       // resume from byte 1024
    ->withProgress(function (int $total, int $done): void {
        // progress indicator
    })
    ->get();
```

## Uploading files

```php
Curl::request('https://api.example.com/upload')
    ->withMultipart(
        ['title' => 'Report'],               // text fields
        ['document' => '/path/report.pdf']   // file (a list is allowed — files[])
    )
    ->post();
```

More in [File uploads](Feature-Uploads.md): multiple files, MIME type and
file name, sending from memory, streaming upload of large files.

## Next steps

- [Features](Features.md) — a page for every feature
- [Comparison with alternatives](Comparison.md)
- [Architecture](Architecture.md)
- [Testing and quality](Testing.md)

---

[🇷🇺 Русский](../ru/Quick-start.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Quick-start.md) · [🇫🇷 Français](../fr/Quick-start.md) · [🇪🇸 Español](../es/Quick-start.md) · [🇮🇹 Italiano](../it/Quick-start.md)
