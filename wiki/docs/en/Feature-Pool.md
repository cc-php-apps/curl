[🇷🇺 Русский](../ru/Feature-Pool.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Pool.md) · [🇫🇷 Français](../fr/Feature-Pool.md) · [🇪🇸 Español](../es/Feature-Pool.md) · [🇮🇹 Italiano](../it/Feature-Pool.md)

# Параллельный пул

> **Note:** This page is maintained in Russian and updated during development. For the current, authoritative version see the [Russian original](../ru/Feature-Pool.md).

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Concurrent requests (curl_multi) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | tie: 7 |
| Concurrency window | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | tie: 4 |
| Pool results as they complete | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | tie: 5 |
| Promises / async API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | tie: 4 |
| HTTP/2 server push | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | tie: 3 |
| Non-blocking tick for event loops | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 3 |
| **Total** | **6/6** | 5/6 | **6/6** | 3/6 | 2/6 | 3/6 | 1/6 | 2/6 | tie: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Pool.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Pool.md) · [🇫🇷 Français](../fr/Feature-Pool.md) · [🇪🇸 Español](../es/Feature-Pool.md) · [🇮🇹 Italiano](../it/Feature-Pool.md)
