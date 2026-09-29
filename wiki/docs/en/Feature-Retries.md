[🇷🇺 Русский](../ru/Feature-Retries.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Retries.md) · [🇫🇷 Français](../fr/Feature-Retries.md) · [🇪🇸 Español](../es/Feature-Retries.md) · [🇮🇹 Italiano](../it/Feature-Retries.md)

# Ретраи с экспоненциальным backoff

> **Note:** This page is maintained in Russian and updated during development. For the current, authoritative version see the [Russian original](../ru/Feature-Retries.md).

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Request retries | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | tie: 4 |
| Exponential backoff with jitter | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| Retry-After support | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| **Total** | **3/3** | 1/3 | **3/3** | 0/3 | 0/3 | 1/3 | 0/3 | 0/3 | tie: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Retries.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Retries.md) · [🇫🇷 Français](../fr/Feature-Retries.md) · [🇪🇸 Español](../es/Feature-Retries.md) · [🇮🇹 Italiano](../it/Feature-Retries.md)
