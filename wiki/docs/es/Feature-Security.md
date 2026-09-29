[🇷🇺 Русский](../ru/Feature-Security.md) · [🇬🇧 English](../en/Feature-Security.md) · [🇩🇪 Deutsch](../de/Feature-Security.md) · [🇫🇷 Français](../fr/Feature-Security.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Security.md)

# Безопасность

> **Nota:** Esta página se mantiene en ruso y se actualiza durante el desarrollo. Para la versión actual y autorizada, consulte el [original en ruso](../ru/Feature-Security.md).

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| mTLS (client certificate) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | empate: 4 |
| Public key pinning | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 2 |
| SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| Secret redaction in logs and errors | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Response size limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | empate: 2 |
| Minimum TLS version | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 3 |
| Server certificate chain | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 2 |
| **Total** | **7/7** | 2/7 | 5/7 | 0/7 | 0/7 | 1/7 | 1/7 | 5/7 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Security.md) · [🇬🇧 English](../en/Feature-Security.md) · [🇩🇪 Deutsch](../de/Feature-Security.md) · [🇫🇷 Français](../fr/Feature-Security.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Security.md)
