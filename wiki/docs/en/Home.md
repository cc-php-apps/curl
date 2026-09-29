[🇷🇺 Русский](../ru/Home.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Home.md) · [🇫🇷 Français](../fr/Home.md) · [🇪🇸 Español](../es/Home.md) · [🇮🇹 Italiano](../it/Home.md)

# CloudCastle Curl

The most full-featured HTTP client for PHP 8.1+ built on cURL: a fluent API
and PSR-18, promises, a concurrent pool with a non-blocking `tick()` for event loops,
HTTP/2 server push, cache, rate limiting, SSE, HAR, SSRF protection on every hop and
response parsing into JSON/XML/YAML/NEON.

## Navigation

- [Quick start](Quick-start.md)
- [Features](Features.md) — a page for every feature
- [Comparison with alternatives](Comparison.md) — tables with a 🏆 Winner column
- [Architecture](Architecture.md) — lifecycle diagrams
- [Testing and quality](Testing.md)

## Project lifecycle

```mermaid
flowchart LR
    A[Branch and commit] --> B[Local chain: lint, psalm, phpstan, phpmd, phpcs, rector, deptrac]
    B --> C[Tests, 100% mutations, leaks, performance]
    C --> D[Pull request on GitVerse]
    D --> E[CI: PHP 8.1–8.5, quality, security]
    E --> F[Merge commit into main]
    F --> G[Comparison with alternatives: README and wiki tables]
    F --> H[SemVer tag and release]
    H --> I[Packagist: auto-update]
    H --> J[GitVerse Pages: documentation]
```

## Installation

```bash
composer require cloud-castle/curl
```

PHP 8.1+, `ext-curl`, `ext-json`, `ext-mbstring` (`ext-dom`/`ext-libxml` for
XML). Dependencies are limited to cloud-castle packages and PSR interfaces.

## Example

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://api.example.com/users')
    ->withBearerToken('token')
    ->withRetries(3)
    ->get();

$users = $response->json();
```

---

[🇷🇺 Русский](../ru/Home.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Home.md) · [🇫🇷 Français](../fr/Home.md) · [🇪🇸 Español](../es/Home.md) · [🇮🇹 Italiano](../it/Home.md)
