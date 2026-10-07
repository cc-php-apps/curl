[🇷🇺 Русский](../ru/Home.md) · [🇬🇧 English](../en/Home.md) · [🇩🇪 Deutsch](../de/Home.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Home.md) · [🇮🇹 Italiano](../it/Home.md)

# CloudCastle Curl

Le client HTTP le plus complet pour PHP 8.1+ basé sur cURL : API fluide
et PSR-18, promesses, pool parallèle avec `tick()` non bloquant pour les boucles d'événements,
HTTP/2 server push, cache, limitation de débit, SSE, HAR, protection contre la SSRF à chaque saut et
analyse de la réponse en JSON/XML/YAML/NEON.

## Navigation

- [Démarrage rapide](Quick-start.md)
- [Fonctionnalités](Features.md) — une page par fonctionnalité
- [Comparaison avec les alternatives](Comparison.md) — tableaux avec la colonne 🏆 Gagnant
- [Architecture](Architecture.md) — diagrammes du cycle de vie
- [Tests et qualité](Testing.md)

## Cycle de vie du projet

```mermaid
flowchart LR
    A[Branche et commit] --> B[Chaîne locale : lint, psalm, phpstan, phpmd, phpcs, rector, deptrac]
    B --> C[Tests, mutations 100 %, fuites, performances]
    C --> D[Pull request sur GitVerse]
    D --> E[CI : PHP 8.1–8.5, qualité, sécurité]
    E --> F[Commit de fusion dans main]
    F --> G[Comparaison avec les alternatives : tableaux du README et du wiki]
    F --> H[Tag SemVer et version]
    H --> I[Packagist : mise à jour automatique]
    H --> J[GitVerse Pages : documentation]
```

## Installation

```bash
composer require cloud-castle/curl
```

PHP 8.1+, `ext-curl`, `ext-json`, `ext-mbstring` (`ext-dom`/`ext-libxml` pour
XML). Dépendances : uniquement des paquets cloud-castle et des interfaces PSR.

## Exemple

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://api.example.com/users')
    ->withBearerToken('token')
    ->withRetries(3)
    ->get();

$users = $response->json();
```

---

[🇷🇺 Русский](../ru/Home.md) · [🇬🇧 English](../en/Home.md) · [🇩🇪 Deutsch](../de/Home.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Home.md) · [🇮🇹 Italiano](../it/Home.md)
