[🇷🇺 Русский](../ru/Feature-Streaming.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Streaming.md) · [🇫🇷 Français](../fr/Feature-Streaming.md) · [🇪🇸 Español](../es/Feature-Streaming.md) · [🇮🇹 Italiano](../it/Feature-Streaming.md)

# Потоковая передача

> **Note:** This page is maintained in Russian and updated during development. For the current, authoritative version see the [Russian original](../ru/Feature-Streaming.md).

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Streaming download to a file | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | tie: 5 |
| Body chunk callback | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | tie: 4 |
| Resumable download (Range) | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | tie: 2 |
| Segmented parallel download | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | tie: 2 |
| Transfer progress | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | tie: 5 |
| Response size limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | tie: 2 |
| Server-Sent Events | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| **Total** | **7/7** | 3/7 | 4/7 | 0/7 | 0/7 | 4/7 | 4/7 | 5/7 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Streaming.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Streaming.md) · [🇫🇷 Français](../fr/Feature-Streaming.md) · [🇪🇸 Español](../es/Feature-Streaming.md) · [🇮🇹 Italiano](../it/Feature-Streaming.md)
