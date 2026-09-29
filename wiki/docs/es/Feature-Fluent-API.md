[🇷🇺 Русский](../ru/Feature-Fluent-API.md) · [🇬🇧 English](../en/Feature-Fluent-API.md) · [🇩🇪 Deutsch](../de/Feature-Fluent-API.md) · [🇫🇷 Français](../fr/Feature-Fluent-API.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Fluent-API.md)

# Текучий API запроса

> **Nota:** Esta página se mantiene en ruso y se actualiza durante el desarrollo. Para la versión actual y autorizada, consulte el [original en ruso](../ru/Feature-Fluent-API.md).

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Fluent request builder | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | empate: 4 |
| URI templates (RFC 6570) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| IDN domains (punycode) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | empate: 4 |
| Exceptions on 4xx/5xx | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | empate: 4 |
| Raw cURL options | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | empate: 7 |
| Delay before sending | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| **Total** | **7/7** | 5/7 | 5/7 | 1/7 | 1/7 | 1/7 | 4/7 | 1/7 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Fluent-API.md) · [🇬🇧 English](../en/Feature-Fluent-API.md) · [🇩🇪 Deutsch](../de/Feature-Fluent-API.md) · [🇫🇷 Français](../fr/Feature-Fluent-API.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Fluent-API.md)
