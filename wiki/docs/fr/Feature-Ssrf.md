[🇷🇺 Русский](../ru/Feature-Ssrf.md) · [🇬🇧 English](../en/Feature-Ssrf.md) · [🇩🇪 Deutsch](../de/Feature-Ssrf.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Ssrf.md) · [🇮🇹 Italiano](../it/Feature-Ssrf.md)

# Защита от SSRF

> **Note :** Cette page est maintenue en russe et mise à jour pendant le développement. Pour la version actuelle et de référence, voir l’[original russe](../ru/Feature-Ssrf.md).

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| DNS pinning (resolve) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 2 |
| **Total** | **2/2** | 0/2 | **2/2** | 0/2 | 0/2 | 0/2 | 0/2 | 1/2 | égalité : 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Ssrf.md) · [🇬🇧 English](../en/Feature-Ssrf.md) · [🇩🇪 Deutsch](../de/Feature-Ssrf.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Ssrf.md) · [🇮🇹 Italiano](../it/Feature-Ssrf.md)
