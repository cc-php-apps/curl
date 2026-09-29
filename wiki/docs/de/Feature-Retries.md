[🇷🇺 Русский](../ru/Feature-Retries.md) · [🇬🇧 English](../en/Feature-Retries.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Retries.md) · [🇪🇸 Español](../es/Feature-Retries.md) · [🇮🇹 Italiano](../it/Feature-Retries.md)

# Ретраи с экспоненциальным backoff

> **Hinweis:** Diese Seite wird auf Russisch gepflegt und während der Entwicklung aktualisiert. Die aktuelle, maßgebliche Fassung finden Sie im [russischen Original](../ru/Feature-Retries.md).

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Request retries | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | Gleichstand: 4 |
| Exponential backoff with jitter | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| Retry-After support | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| **Gesamt** | **3/3** | 1/3 | **3/3** | 0/3 | 0/3 | 1/3 | 0/3 | 0/3 | Gleichstand: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Retries.md) · [🇬🇧 English](../en/Feature-Retries.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Retries.md) · [🇪🇸 Español](../es/Feature-Retries.md) · [🇮🇹 Italiano](../it/Feature-Retries.md)
