[🇷🇺 Русский](../ru/Feature-Redirects.md) · [🇬🇧 English](../en/Feature-Redirects.md) · [🇩🇪 Deutsch](../de/Feature-Redirects.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Redirects.md) · [🇮🇹 Italiano](../it/Feature-Redirects.md)

# Redirections

Les redirections sont traitées manuellement — un saut à la fois — au lieu de
`CURLOPT_FOLLOWLOCATION`. Cela apporte contrôle et sécurité : **avant chaque**
saut, la [vérification SSRF](Feature-Ssrf.md) est de nouveau effectuée et, en cas
de changement d’hôte, les en-têtes sensibles (`Authorization`, cookies) sont
retirés afin que les identifiants ne fuient pas vers un domaine tiers.

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://example.com/legacy')
    ->withRedirects(5)   // 5 sauts au maximum
    ->get();

echo $response->effectiveUrl();   // adresse finale après les redirections
```

Pour désactiver complètement les redirections : `withoutRedirects()`.

## Cycle de vie

```mermaid
flowchart TD
    A[requête] --> B[effectuer l’échange]
    B --> C{réponse 3xx avec Location ?}
    C -->|non| D[renvoyer la Response]
    C -->|oui| E{limite de sauts non atteinte ?}
    E -->|non| D
    E -->|oui| F[construire l’adresse cible]
    F --> G[nouvelle vérification SSRF]
    G --> H{changement d’hôte ?}
    H -->|oui| I[retirer Authorization et les cookies]
    H -->|non| J[conserver les en-têtes]
    I --> B
    J --> B
```

## Pourquoi pas CURLOPT_FOLLOWLOCATION

Le suivi intégré de cURL ne revérifie pas la cible vis-à-vis des SSRF et peut
envoyer les en-têtes d’autorisation vers un nouvel hôte. Les sauts manuels
éliminent ces deux risques.

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Redirects | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | égalité : 6 |
| Redirect history | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | égalité : 3 |
| **Total** | **2/2** | **2/2** | 1/2 | 1/2 | 0/2 | 1/2 | **2/2** | 1/2 | égalité : 3 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Redirects.md) · [🇬🇧 English](../en/Feature-Redirects.md) · [🇩🇪 Deutsch](../de/Feature-Redirects.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Redirects.md) · [🇮🇹 Italiano](../it/Feature-Redirects.md)
