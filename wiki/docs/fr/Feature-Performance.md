[🇷🇺 Русский](../ru/Feature-Performance.md) · [🇬🇧 English](../en/Feature-Performance.md) · [🇩🇪 Deutsch](../de/Feature-Performance.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Performance.md) · [🇮🇹 Italiano](../it/Feature-Performance.md)

# Performance

Le client par défaut est réglé pour de hautes performances dès l'installation et
ne sacrifie pas la sécurité : la vérification TLS, la protection contre le SSRF et
le masquage des secrets restent actifs. Les chemins rapides sont activés par
défaut — aucune configuration séparée n'est nécessaire.

## Réutilisation des connexions (keep-alive)

Le gestionnaire conserve un seul handle cURL et le réutilise d'un échange à
l'autre : entre les requêtes, `curl_reset` est appelé (les options sont effacées),
mais le pool de connexions TCP/TLS est conservé. Ainsi, les requêtes répétées vers
le même hôte **n'effectuent pas de nouvelle connexion TCP ni de nouvelle poignée
de main TLS** — la partie la plus coûteuse en temps d'une requête HTTP. De plus,
`CURLOPT_TCP_KEEPALIVE` est activé afin que la connexion ne soit pas coupée par un
délai d'expiration du NAT/pare-feu.

La sécurité n'en souffre pas : les options TLS (vérification du certificat,
épinglage, etc.) sont réappliquées à chaque échange, et keep-alive ne réutilise pas
une connexion entre des paramètres TLS différents.

```php
use CloudCastle\Curl\Curl;

// Les requêtes répétées vers le même hôte réutilisent la connexion automatiquement.
$a = Curl::request('https://api.example.com/1')->get();
$b = Curl::request('https://api.example.com/2')->get(); // sans nouvelle poignée de main
```

## Cache DNS et TLS partagé

Par défaut, le client standard utilise un pool
[`ShareHandle`](Feature-Share.md) partagé avec un cache de sessions DNS et TLS.
Cela accélère à la fois le [pool](Feature-Pool.md) parallèle et les cas où le
handle est tout de même recréé : la résolution des noms et les sessions TLS sont
réutilisées entre les requêtes.

## Résolution DNS unique dans la protection contre le SSRF

La protection contre le SSRF résout le nom d'hôte afin de vérifier si son IP
appartient à des plages internes. Auparavant, cURL résolvait à nouveau le même nom
lors de la connexion — une double résolution DNS à chaque requête. Désormais,
l'adresse IP vérifiée est fixée sur la connexion (`CURLOPT_RESOLVE`), de sorte que
cURL **ne résout pas le nom une seconde fois** et se connecte exactement à
l'adresse vérifiée.

Ce n'est pas seulement plus rapide, mais aussi **plus sûr** : cela ferme la fenêtre
d'usurpation DNS entre la vérification et la connexion (DNS-rebinding) — cURL ne
peut pas se rendre à une adresse différente de celle vérifiée. Voir aussi
[Protection contre le SSRF](Feature-Ssrf.md).

## Faible surcharge CPU

- Le pipeline de middleware est construit une seule fois par client, et non à
  chaque requête.
- Le mode du récepteur de corps (mémoire / fichier / gestionnaire de fragments)
  dans l'accumulateur de réponse est calculé à l'avance — aucune vérification de
  type n'est dépensée pour chaque fragment du corps.
- Le corps n'est pas mis en tampon en entier lors d'un
  [téléchargement](Feature-Streaming.md) en flux.

## Parallélisme

Pour les requêtes en masse, utilisez le [pool](Feature-Pool.md) basé sur
`curl_multi` avec une fenêtre de concurrence — il exécute les requêtes en parallèle
et partage le cache DNS/TLS.

## Cycle de vie d'un échange

```mermaid
flowchart TD
    A[Requête] --> B{handle présent ?}
    B -->|non| C[curl_init : créer]
    B -->|oui| D[curl_reset : effacer les options, conserver les connexions]
    C --> E[définir les options et les options de sécurité]
    D --> E
    E --> F{hôte déjà dans le pool de connexions ?}
    F -->|oui| G[réutiliser TCP/TLS]
    F -->|non| H[nouvelle connexion et poignée de main]
    G --> I[échange]
    H --> I
```

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP/2 | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | égalité : 6 |
| HTTP/3 | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | **CloudCastle** |
| curl_share: shared DNS/TLS/connections | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 2 |
| Timings (DNS/TLS/TTFB) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | égalité : 4 |
| Concurrency window | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | égalité : 4 |
| Transfer speed limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | **CloudCastle** |
| Idle (read) timeout | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 3 |
| **Total** | **7/7** | 4/7 | 5/7 | 1/7 | 1/7 | 3/7 | 0/7 | 5/7 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Performance.md) · [🇬🇧 English](../en/Feature-Performance.md) · [🇩🇪 Deutsch](../de/Feature-Performance.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Performance.md) · [🇮🇹 Italiano](../it/Feature-Performance.md)
