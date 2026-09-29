[🇷🇺 Русский](../ru/Feature-Logging.md) · [🇬🇧 English](../en/Feature-Logging.md) · [🇩🇪 Deutsch](../de/Feature-Logging.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Logging.md) · [🇮🇹 Italiano](../it/Feature-Logging.md)

# Journalisation PSR-3

## Pourquoi

`LogMiddleware` écrit chaque échange dans n'importe quel logger PSR-3 : méthode, adresse, statut, durée et erreur. Les mots de passe dans les URL et les paramètres secrets sont masqués avant l'écriture, les journaux peuvent donc partir sans risque vers des systèmes externes. Les niveaux de succès et d'erreur sont configurables.

## Utilisation

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\LogMiddleware;
use Psr\Log\LogLevel;

$client = Client::create(null, new LogMiddleware($logger, successLevel: LogLevel::DEBUG));

// info: HTTP GET https://user:***@api.example.com/?token=*** → 200 …
$client->request('https://user:secret@api.example.com/?token=abc')->get();
```

## Cycle de vie

```mermaid
flowchart LR
    A[Request] --> B[start timer]
    B --> C[next middleware]
    C -->|response| D[redact URL]
    C -->|exception| E[redact URL and error text]
    D --> F[logger->log successLevel]
    E --> G[logger->log errorLevel + rethrow]
```

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| PSR-3 logging | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | égalité : 4 |
| Secret redaction in logs and errors | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Timings (DNS/TLS/TTFB) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | égalité : 4 |
| **Total** | **3/3** | 2/3 | 2/3 | 1/3 | 0/3 | 1/3 | 0/3 | 1/3 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Logging.md) · [🇬🇧 English](../en/Feature-Logging.md) · [🇩🇪 Deutsch](../de/Feature-Logging.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Logging.md) · [🇮🇹 Italiano](../it/Feature-Logging.md)
