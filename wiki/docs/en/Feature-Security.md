[🇷🇺 Русский](../ru/Feature-Security.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Security.md) · [🇫🇷 Français](../fr/Feature-Security.md) · [🇪🇸 Español](../es/Feature-Security.md) · [🇮🇹 Italiano](../it/Feature-Security.md)

# Безопасность

> **Note:** This page is maintained in Russian and updated during development. For the current, authoritative version see the [Russian original](../ru/Feature-Security.md).

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| mTLS (client certificate) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | tie: 4 |
| Public key pinning | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 2 |
| SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | tie: 2 |
| Secret redaction in logs and errors | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Response size limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | tie: 2 |
| Minimum TLS version | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 3 |
| Server certificate chain | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | tie: 2 |
| **Total** | **7/7** | 2/7 | 5/7 | 0/7 | 0/7 | 1/7 | 1/7 | 5/7 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Security.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Security.md) · [🇫🇷 Français](../fr/Feature-Security.md) · [🇪🇸 Español](../es/Feature-Security.md) · [🇮🇹 Italiano](../it/Feature-Security.md)
