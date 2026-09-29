[🇷🇺 Русский](../ru/Home.md) · [🇬🇧 English](../en/Home.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Home.md) · [🇪🇸 Español](../es/Home.md) · [🇮🇹 Italiano](../it/Home.md)

# CloudCastle Curl

Der funktionsreichste HTTP-Client für PHP 8.1+ auf Basis von cURL: Fluent API
und PSR-18, Promises, paralleler Pool mit nicht blockierendem `tick()` für Event
Loops, HTTP/2 Server Push, Cache, Rate Limit, SSE, HAR, SSRF-Schutz bei jedem
Hop und Parsen der Antwort als JSON/XML/YAML/NEON.

## Navigation

- [Schnellstart](Quick-start.md)
- [Funktionen](Features.md) — eine Seite pro Funktion
- [Vergleich mit Alternativen](Comparison.md) — Tabellen mit der Spalte 🏆 Sieger
- [Architektur](Architecture.md) — Lebenszyklusdiagramme
- [Tests und Qualität](Testing.md)

## Lebenszyklus des Projekts

```mermaid
flowchart LR
    A[Branch und Commit] --> B[Lokale Kette: lint, psalm, phpstan, phpmd, phpcs, rector, deptrac]
    B --> C[Tests, Mutationen 100%, Lecks, Leistung]
    C --> D[Pull Request auf GitVerse]
    D --> E[CI: PHP 8.1–8.5, Qualität, Sicherheit]
    E --> F[Merge-Commit in main]
    F --> G[Vergleich mit Alternativen: Tabellen in README und Wiki]
    F --> H[SemVer-Tag und Release]
    H --> I[Packagist: automatische Aktualisierung]
    H --> J[GitVerse Pages: Dokumentation]
```

## Installation

```bash
composer require cloud-castle/curl
```

PHP 8.1+, `ext-curl`, `ext-json`, `ext-mbstring` (`ext-dom`/`ext-libxml` für
XML). Abhängigkeiten — nur cloud-castle-Pakete und PSR-Schnittstellen.

## Beispiel

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://api.example.com/users')
    ->withBearerToken('token')
    ->withRetries(3)
    ->get();

$users = $response->json();
```

---

[🇷🇺 Русский](../ru/Home.md) · [🇬🇧 English](../en/Home.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Home.md) · [🇪🇸 Español](../es/Home.md) · [🇮🇹 Italiano](../it/Home.md)
