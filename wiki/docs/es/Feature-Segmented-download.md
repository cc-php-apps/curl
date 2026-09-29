[🇷🇺 Русский](../ru/Feature-Segmented-download.md) · [🇬🇧 English](../en/Feature-Segmented-download.md) · [🇩🇪 Deutsch](../de/Feature-Segmented-download.md) · [🇫🇷 Français](../fr/Feature-Segmented-download.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Segmented-download.md)

# Descarga segmentada en paralelo

## Por qué

Los archivos grandes de servidores que limitan una sola conexión se descargan más rápido por partes. `SegmentedDownload` obtiene el tamaño con una petición HEAD, divide el archivo en segmentos `Range` y los descarga en paralelo mediante el pool, escribiendo cada fragmento en su desplazamiento. Si el servidor no admite rangos, se realiza una descarga en streaming normal.

## Cómo usarlo

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\SegmentedDownload;

$bytes = (new SegmentedDownload(Client::create(), segments: 8))
    ->download('https://mirror.example.com/distro.iso', '/tmp/distro.iso');
```

## Ciclo de vida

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

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Segmented parallel download | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | empate: 2 |
| Resumable download (Range) | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | empate: 2 |
| **Total** | **2/2** | 0/2 | 0/2 | 0/2 | 0/2 | **2/2** | 0/2 | 1/2 | empate: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Segmented-download.md) · [🇬🇧 English](../en/Feature-Segmented-download.md) · [🇩🇪 Deutsch](../de/Feature-Segmented-download.md) · [🇫🇷 Français](../fr/Feature-Segmented-download.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Segmented-download.md)
