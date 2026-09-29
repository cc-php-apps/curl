[🇷🇺 Русский](../ru/Home.md) · [🇬🇧 English](../en/Home.md) · [🇩🇪 Deutsch](../de/Home.md) · [🇫🇷 Français](../fr/Home.md) · [🇪🇸 Español](../es/Home.md) · **🇮🇹 Italiano**

# CloudCastle Curl

Il client HTTP più completo per PHP 8.1+ basato su cURL: API fluente
e PSR-18, promise, pool parallelo con `tick()` non bloccante per gli event loop,
HTTP/2 server push, cache, rate limit, SSE, HAR, protezione SSRF a ogni hop e
analisi della risposta in JSON/XML/YAML/NEON.

## Navigazione

- [Avvio rapido](Quick-start.md)
- [Funzionalità](Features.md) — una pagina per ogni funzionalità
- [Confronto con le alternative](Comparison.md) — tabelle con la colonna 🏆 Vincitore
- [Architettura](Architecture.md) — diagrammi del ciclo di vita
- [Test e qualità](Testing.md)

## Ciclo di vita del progetto

```mermaid
flowchart LR
    A[Branch e commit] --> B[Catena locale: lint, psalm, phpstan, phpmd, phpcs, rector, deptrac]
    B --> C[Test, mutazioni 100%, perdite di memoria, prestazioni]
    C --> D[Pull request su GitVerse]
    D --> E[CI: PHP 8.1–8.5, qualità, sicurezza]
    E --> F[Commit di merge in main]
    F --> G[Confronto con le alternative: tabelle di README e wiki]
    F --> H[Tag SemVer e release]
    H --> I[Packagist: aggiornamento automatico]
    H --> J[GitVerse Pages: documentazione]
```

## Installazione

```bash
composer require cloud-castle/curl
```

PHP 8.1+, `ext-curl`, `ext-json`, `ext-mbstring` (`ext-dom`/`ext-libxml` per
XML). Le dipendenze sono solo pacchetti cloud-castle e interfacce PSR.

## Esempio

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://api.example.com/users')
    ->withBearerToken('token')
    ->withRetries(3)
    ->get();

$users = $response->json();
```

---

[🇷🇺 Русский](../ru/Home.md) · [🇬🇧 English](../en/Home.md) · [🇩🇪 Deutsch](../de/Home.md) · [🇫🇷 Français](../fr/Home.md) · [🇪🇸 Español](../es/Home.md) · **🇮🇹 Italiano**
