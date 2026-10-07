[🇷🇺 Русский](../ru/Home.md) · [🇬🇧 English](../en/Home.md) · [🇩🇪 Deutsch](../de/Home.md) · [🇫🇷 Français](../fr/Home.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Home.md)

# CloudCastle Curl

El cliente HTTP más completo para PHP 8.1+ basado en cURL: API fluida y PSR-18,
promesas, pool paralelo con `tick()` no bloqueante para event loops,
HTTP/2 server push, caché, rate limit, SSE, HAR, protección SSRF en cada salto y
análisis de la respuesta en JSON/XML/YAML/NEON.

## Navegación

- [Inicio rápido](Quick-start.md)
- [Características](Features.md): una página por característica
- [Comparación con alternativas](Comparison.md): tablas con la columna 🏆 Ganador
- [Arquitectura](Architecture.md): diagramas del ciclo de vida
- [Pruebas y calidad](Testing.md)

## Ciclo de vida del proyecto

```mermaid
flowchart LR
    A[Rama y commit] --> B[Cadena local: lint, psalm, phpstan, phpmd, phpcs, rector, deptrac]
    B --> C[Pruebas, mutaciones 100%, fugas, rendimiento]
    C --> D[Pull request en GitVerse]
    D --> E[CI: PHP 8.1–8.5, calidad, seguridad]
    E --> F[Commit de fusión en main]
    F --> G[Comparación con alternativas: tablas del README y la wiki]
    F --> H[Etiqueta SemVer y release]
    H --> I[Packagist: actualización automática]
    H --> J[GitVerse Pages: documentación]
```

## Instalación

```bash
composer require cloud-castle/curl
```

PHP 8.1+, `ext-curl`, `ext-json`, `ext-mbstring` (`ext-dom`/`ext-libxml` para
XML). Dependencias: solo paquetes cloud-castle e interfaces PSR.

## Ejemplo

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://api.example.com/users')
    ->withBearerToken('token')
    ->withRetries(3)
    ->get();

$users = $response->json();
```

---

[🇷🇺 Русский](../ru/Home.md) · [🇬🇧 English](../en/Home.md) · [🇩🇪 Deutsch](../de/Home.md) · [🇫🇷 Français](../fr/Home.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Home.md)
