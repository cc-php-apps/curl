[🇷🇺 Русский](../ru/Feature-Segmented-download.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Segmented-download.md) · [🇫🇷 Français](../fr/Feature-Segmented-download.md) · [🇪🇸 Español](../es/Feature-Segmented-download.md) · [🇮🇹 Italiano](../it/Feature-Segmented-download.md)

# Segmented parallel download

## Why

Large files from servers that throttle a single connection download faster in parts. `SegmentedDownload` learns the size with a HEAD request, splits the file into `Range` segments and downloads them in parallel through the pool, writing each chunk to its own offset. If the server does not support ranges, a regular streaming download is performed.

## How to use

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\SegmentedDownload;

$bytes = (new SegmentedDownload(Client::create(), segments: 8))
    ->download('https://mirror.example.com/distro.iso', '/tmp/distro.iso');
```

## Lifecycle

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

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Segmented parallel download | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | tie: 2 |
| Resumable download (Range) | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | tie: 2 |
| **Total** | **2/2** | 0/2 | 0/2 | 0/2 | 0/2 | **2/2** | 0/2 | 1/2 | tie: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Segmented-download.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Segmented-download.md) · [🇫🇷 Français](../fr/Feature-Segmented-download.md) · [🇪🇸 Español](../es/Feature-Segmented-download.md) · [🇮🇹 Italiano](../it/Feature-Segmented-download.md)
