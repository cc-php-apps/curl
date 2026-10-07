[🇷🇺 Русский](../ru/Feature-Segmented-download.md) · [🇬🇧 English](../en/Feature-Segmented-download.md) · [🇩🇪 Deutsch](../de/Feature-Segmented-download.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Segmented-download.md) · [🇮🇹 Italiano](../it/Feature-Segmented-download.md)

# Téléchargement segmenté parallèle

## Pourquoi

Les gros fichiers des serveurs qui brident une connexion unique se téléchargent plus vite par morceaux. `SegmentedDownload` obtient la taille par une requête HEAD, découpe le fichier en segments `Range` et les télécharge en parallèle via le pool, en écrivant chaque morceau à son décalage. Si le serveur ne gère pas les plages, un téléchargement en flux classique est effectué.

## Utilisation

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\SegmentedDownload;

$bytes = (new SegmentedDownload(Client::create(), segments: 8))
    ->download('https://mirror.example.com/distro.iso', '/tmp/distro.iso');
```

## Cycle de vie

```mermaid
flowchart TD
    A[HEAD] --> B{Accept-Ranges: bytes and size ≥ segments?}
    B -->|no| C[regular streaming download]
    B -->|yes| D[split into N ranges]
    D --> E[pool: parallel GET Range]
    E --> F[write chunk at offset]
    F --> G{all segments succeeded?}
    G -->|yes| H[file size]
    G -->|no| I[CurlException with cause]
```

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Segmented parallel download | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | égalité : 2 |
| Resumable download (Range) | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | égalité : 2 |
| **Total** | **2/2** | 0/2 | 0/2 | 0/2 | 0/2 | **2/2** | 0/2 | 1/2 | égalité : 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Segmented-download.md) · [🇬🇧 English](../en/Feature-Segmented-download.md) · [🇩🇪 Deutsch](../de/Feature-Segmented-download.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Segmented-download.md) · [🇮🇹 Italiano](../it/Feature-Segmented-download.md)
