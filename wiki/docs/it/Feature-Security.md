[🇷🇺 Русский](../ru/Feature-Security.md) · [🇬🇧 English](../en/Feature-Security.md) · [🇩🇪 Deutsch](../de/Feature-Security.md) · [🇫🇷 Français](../fr/Feature-Security.md) · [🇪🇸 Español](../es/Feature-Security.md) · **🇮🇹 Italiano**

# Безопасность

> **Nota:** Questa pagina è mantenuta in russo e aggiornata durante lo sviluppo. Per la versione attuale e autorevole, vedere l’[originale russo](../ru/Feature-Security.md).

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| mTLS (client certificate) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | pari: 4 |
| Public key pinning | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 2 |
| SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| Secret redaction in logs and errors | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Response size limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | pari: 2 |
| **Totale** | **5/5** | 1/5 | 3/5 | 0/5 | 0/5 | 1/5 | 1/5 | 3/5 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Security.md) · [🇬🇧 English](../en/Feature-Security.md) · [🇩🇪 Deutsch](../de/Feature-Security.md) · [🇫🇷 Français](../fr/Feature-Security.md) · [🇪🇸 Español](../es/Feature-Security.md) · **🇮🇹 Italiano**
