[🇷🇺 Русский](../ru/Feature-Fluent-API.md) · [🇬🇧 English](../en/Feature-Fluent-API.md) · [🇩🇪 Deutsch](../de/Feature-Fluent-API.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Fluent-API.md) · [🇮🇹 Italiano](../it/Feature-Fluent-API.md)

# Текучий API запроса

> **Note :** Cette page est maintenue en russe et mise à jour pendant le développement. Pour la version actuelle et de référence, voir l’[original russe](../ru/Feature-Fluent-API.md).

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Fluent request builder | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | égalité : 4 |
| URI templates (RFC 6570) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| IDN domains (punycode) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | égalité : 4 |
| Exceptions on 4xx/5xx | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | égalité : 4 |
| Raw cURL options | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | égalité : 7 |
| Delay before sending | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| **Total** | **7/7** | 5/7 | 5/7 | 1/7 | 1/7 | 1/7 | 4/7 | 1/7 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Fluent-API.md) · [🇬🇧 English](../en/Feature-Fluent-API.md) · [🇩🇪 Deutsch](../de/Feature-Fluent-API.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Fluent-API.md) · [🇮🇹 Italiano](../it/Feature-Fluent-API.md)
