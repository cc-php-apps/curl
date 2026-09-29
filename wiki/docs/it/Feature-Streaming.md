[🇷🇺 Русский](../ru/Feature-Streaming.md) · [🇬🇧 English](../en/Feature-Streaming.md) · [🇩🇪 Deutsch](../de/Feature-Streaming.md) · [🇫🇷 Français](../fr/Feature-Streaming.md) · [🇪🇸 Español](../es/Feature-Streaming.md) · **🇮🇹 Italiano**

# Потоковая передача

> **Nota:** Questa pagina è mantenuta in russo e aggiornata durante lo sviluppo. Per la versione attuale e autorevole, vedere l’[originale russo](../ru/Feature-Streaming.md).

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Streaming download to a file | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | pari: 5 |
| Body chunk callback | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | pari: 4 |
| Resumable download (Range) | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | pari: 2 |
| Segmented parallel download | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | pari: 2 |
| Transfer progress | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | pari: 5 |
| Response size limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | pari: 2 |
| Server-Sent Events | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| Header inspection before the body | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 3 |
| Early transfer abort | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 3 |
| **Totale** | **9/9** | 5/9 | 6/9 | 0/9 | 0/9 | 4/9 | 4/9 | 5/9 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Streaming.md) · [🇬🇧 English](../en/Feature-Streaming.md) · [🇩🇪 Deutsch](../de/Feature-Streaming.md) · [🇫🇷 Français](../fr/Feature-Streaming.md) · [🇪🇸 Español](../es/Feature-Streaming.md) · **🇮🇹 Italiano**
