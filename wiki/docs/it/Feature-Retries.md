[🇷🇺 Русский](../ru/Feature-Retries.md) · [🇬🇧 English](../en/Feature-Retries.md) · [🇩🇪 Deutsch](../de/Feature-Retries.md) · [🇫🇷 Français](../fr/Feature-Retries.md) · [🇪🇸 Español](../es/Feature-Retries.md) · **🇮🇹 Italiano**

# Ретраи с экспоненциальным backoff

> **Nota:** Questa pagina è mantenuta in russo e aggiornata durante lo sviluppo. Per la versione attuale e autorevole, vedere l’[originale russo](../ru/Feature-Retries.md).

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Request retries | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | pari: 4 |
| Exponential backoff with jitter | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| Retry-After support | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| **Totale** | **3/3** | 1/3 | **3/3** | 0/3 | 0/3 | 1/3 | 0/3 | 0/3 | pari: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Retries.md) · [🇬🇧 English](../en/Feature-Retries.md) · [🇩🇪 Deutsch](../de/Feature-Retries.md) · [🇫🇷 Français](../fr/Feature-Retries.md) · [🇪🇸 Español](../es/Feature-Retries.md) · **🇮🇹 Italiano**
