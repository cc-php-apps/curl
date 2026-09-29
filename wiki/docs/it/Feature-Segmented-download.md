[🇷🇺 Русский](../ru/Feature-Segmented-download.md) · [🇬🇧 English](../en/Feature-Segmented-download.md) · [🇩🇪 Deutsch](../de/Feature-Segmented-download.md) · [🇫🇷 Français](../fr/Feature-Segmented-download.md) · [🇪🇸 Español](../es/Feature-Segmented-download.md) · **🇮🇹 Italiano**

# Download segmentato parallelo

## Perché

I file di grandi dimensioni da server che limitano una singola connessione si scaricano più velocemente a pezzi. `SegmentedDownload` ricava la dimensione con una richiesta HEAD, divide il file in segmenti `Range` e li scarica in parallelo tramite il pool, scrivendo ogni pezzo al proprio offset. Se il server non supporta gli intervalli, viene eseguito un normale download in streaming.

## Come usarlo

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\SegmentedDownload;

$bytes = (new SegmentedDownload(Client::create(), segments: 8))
    ->download('https://mirror.example.com/distro.iso', '/tmp/distro.iso');
```

## Ciclo di vita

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

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Segmented parallel download | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | pari: 2 |
| Resumable download (Range) | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | pari: 2 |
| **Totale** | **2/2** | 0/2 | 0/2 | 0/2 | 0/2 | **2/2** | 0/2 | 1/2 | pari: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Segmented-download.md) · [🇬🇧 English](../en/Feature-Segmented-download.md) · [🇩🇪 Deutsch](../de/Feature-Segmented-download.md) · [🇫🇷 Français](../fr/Feature-Segmented-download.md) · [🇪🇸 Español](../es/Feature-Segmented-download.md) · **🇮🇹 Italiano**
