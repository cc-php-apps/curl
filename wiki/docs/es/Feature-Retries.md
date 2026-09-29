[🇷🇺 Русский](../ru/Feature-Retries.md) · [🇬🇧 English](../en/Feature-Retries.md) · [🇩🇪 Deutsch](../de/Feature-Retries.md) · [🇫🇷 Français](../fr/Feature-Retries.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Retries.md)

# Ретраи с экспоненциальным backoff

> **Nota:** Esta página se mantiene en ruso y se actualiza durante el desarrollo. Para la versión actual y autorizada, consulte el [original en ruso](../ru/Feature-Retries.md).

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Request retries | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | empate: 4 |
| Exponential backoff with jitter | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| Retry-After support | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| **Total** | **3/3** | 1/3 | **3/3** | 0/3 | 0/3 | 1/3 | 0/3 | 0/3 | empate: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Retries.md) · [🇬🇧 English](../en/Feature-Retries.md) · [🇩🇪 Deutsch](../de/Feature-Retries.md) · [🇫🇷 Français](../fr/Feature-Retries.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Retries.md)
