[🇷🇺 Русский](../ru/Feature-Ssrf.md) · [🇬🇧 English](../en/Feature-Ssrf.md) · [🇩🇪 Deutsch](../de/Feature-Ssrf.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Ssrf.md) · [🇮🇹 Italiano](../it/Feature-Ssrf.md)

# Protection contre les SSRF

Le SSRF (Server-Side Request Forgery) est une classe d’attaques dans laquelle
l’attaquant contraint le serveur à contacter une adresse interne (métadonnées du
cloud, bases de données, interfaces d’administration). La protection est activée
**par défaut** : l’adresse de chaque requête et de chaque
[redirection](Feature-Redirects.md) est vérifiée avant tout accès au réseau.

Sont bloqués :

- les schémas non sûrs (seuls `http`/`https` sont autorisés) ;
- les plages d’adresses IP privées et réservées (loopback, RFC 1918, link-local,
  `169.254.0.0/16`, IPv6 ULA, etc.).

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\Exception\SsrfException;

try {
    Curl::request('http://169.254.169.254/latest/meta-data/')->get();
} catch (SsrfException $e) {
    // requête bloquée avant l’envoi
}
```

Si l’accès à un réseau privé est réellement nécessaire (service interne),
autorisez-le explicitement pour la requête concernée :

```php
Curl::request('http://10.0.0.5/health')
    ->withPrivateNetwork()   // exception délibérée
    ->get();
```

Pour lever entièrement la protection (déconseillé) : `withoutSsrfProtection()`.

## Cycle de vie de la vérification

```mermaid
flowchart TD
    A[adresse de la requête ou de la redirection] --> B{schéma http/https ?}
    B -->|non| X[SsrfException]
    B -->|oui| C[résolution du nom en IP]
    C --> D{IP dans une plage privée ?}
    D -->|oui| E{withPrivateNetwork ?}
    E -->|non| X
    E -->|oui| F[laisser passer]
    D -->|non| F
    F --> G[effectuer l’échange]
```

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
