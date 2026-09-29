[🇷🇺 Русский](../ru/Feature-Segmented-download.md) · [🇬🇧 English](../en/Feature-Segmented-download.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Segmented-download.md) · [🇪🇸 Español](../es/Feature-Segmented-download.md) · [🇮🇹 Italiano](../it/Feature-Segmented-download.md)

# Segmentierter paralleler Download

## Wozu

Große Dateien von Servern, die eine einzelne Verbindung drosseln, lassen sich in Teilen schneller laden. `SegmentedDownload` ermittelt die Größe per HEAD-Anfrage, teilt die Datei in `Range`-Segmente und lädt sie parallel über den Pool, wobei jedes Stück an seinen Versatz geschrieben wird. Unterstützt der Server keine Bereiche, erfolgt ein normaler Streaming-Download.

## Verwendung

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\SegmentedDownload;

$bytes = (new SegmentedDownload(Client::create(), segments: 8))
    ->download('https://mirror.example.com/distro.iso', '/tmp/distro.iso');
```

## Lebenszyklus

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

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Segmented parallel download | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | Gleichstand: 2 |
| Resumable download (Range) | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 2 |
| **Gesamt** | **2/2** | 0/2 | 0/2 | 0/2 | 0/2 | **2/2** | 0/2 | 1/2 | Gleichstand: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Segmented-download.md) · [🇬🇧 English](../en/Feature-Segmented-download.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Segmented-download.md) · [🇪🇸 Español](../es/Feature-Segmented-download.md) · [🇮🇹 Italiano](../it/Feature-Segmented-download.md)
