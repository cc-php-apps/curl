[🇷🇺 Русский](../ru/Feature-Retries.md) · [🇬🇧 English](../en/Feature-Retries.md) · [🇩🇪 Deutsch](../de/Feature-Retries.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Retries.md) · [🇮🇹 Italiano](../it/Feature-Retries.md)

# Nouvelles tentatives avec backoff exponentiel

Une nouvelle tentative est effectuée en cas d’erreur réseau et pour les réponses
que le serveur considère comme temporaires (par défaut `429`, `500`, `502`, `503`, `504`).
Le délai croît de façon exponentielle avec une gigue (jitter) et, lorsque l’en-tête
`Retry-After` est présent, le temps d’attente indiqué par le serveur est respecté.

```php
use CloudCastle\Curl\Curl;

Curl::request('https://api.example.com/orders')
    ->withRetries(3)   // jusqu’à 3 nouvelles tentatives
    ->post();
```

Le réglage fin des délais se fait via `Backoff`, et la politique (quelles réponses
retenter) via `RetryPolicy` :

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\Retry\Backoff;

Curl::request($url)
    ->withRetries(5, new Backoff(baseDelay: 0.2, multiplier: 2.0, maxDelay: 10.0))
    ->get();
```

## Cycle de vie

```mermaid
flowchart TD
    A[requête] --> B[effectuer l’échange]
    B --> C{succès ou réponse non retentable ?}
    C -->|oui| D[renvoyer la Response]
    C -->|non| E{tentatives restantes ?}
    E -->|non| F[renvoyer la dernière réponse / lever une exception]
    E -->|oui| G{Retry-After présent ?}
    G -->|oui| H[attendre le délai indiqué par le serveur]
    G -->|non| I[attendre base × multiplier^tentative + gigue]
    H --> B
    I --> B
```

## Retry-After

Les deux formats de l’en-tête sont pris en charge : un nombre de secondes et une
date HTTP. Le délai indiqué par le serveur est prioritaire sur le délai calculé —
cela réduit le risque d’aggraver la surcharge du service.

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Request retries | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | égalité : 4 |
| Exponential backoff with jitter | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| Retry-After support | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| **Total** | **3/3** | 1/3 | **3/3** | 0/3 | 0/3 | 1/3 | 0/3 | 0/3 | égalité : 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Retries.md) · [🇬🇧 English](../en/Feature-Retries.md) · [🇩🇪 Deutsch](../de/Feature-Retries.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Retries.md) · [🇮🇹 Italiano](../it/Feature-Retries.md)
