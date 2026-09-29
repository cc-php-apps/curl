[🇷🇺 Русский](../ru/Feature-Share.md) · [🇬🇧 English](../en/Feature-Share.md) · [🇩🇪 Deutsch](../de/Feature-Share.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Share.md) · [🇮🇹 Italiano](../it/Feature-Share.md)

# Descripteur partagé (`curl_share`)

`ShareHandle` encapsule `curl_share_init` et permet à plusieurs requêtes de
réutiliser un cache commun : résolution DNS, sessions TLS, cookies et (lorsque
c’est pris en charge) pool de connexions. Les séries de requêtes vers un même hôte
s’en trouvent nettement accélérées — inutile de résoudre à nouveau le nom et de
rétablir la session TLS.

Le client par défaut (`Client::create()`) partage déjà le DNS, les sessions TLS et
les connexions — y compris entre les lots du pool parallèle : un nouveau lot vers
les mêmes hôtes ne rouvre pas les connexions. Un `ShareHandle` dédié n’est
nécessaire que pour modifier l’ensemble des données partagées ou pour les
partager entre différents clients.

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\ShareHandle;

$share = new ShareHandle(
    shareDns: true,
    shareSsl: true,
    shareCookies: false,
    shareConnections: true,
);

foreach ($paths as $path) {
    Curl::request('https://api.example.com' . $path)
        ->withShare($share)
        ->get();
}

$share->close();  // libérer la ressource une fois la série terminée
```

## Cycle de vie

```mermaid
flowchart TD
    A[new ShareHandle : choisir ce qui est partagé] --> B[withShare sur chaque requête]
    B --> C[requête 1 : résolution DNS + poignée de main TLS]
    C --> D[cache DNS/TLS conservé dans le share]
    D --> E[requêtes 2..N : réutilisent le cache]
    E --> F[close : libérer curl_share]
```

## Quand l’utiliser

- De nombreuses requêtes vers un ou plusieurs hôtes permanents.
- Un contexte de cookies commun entre les requêtes est nécessaire (`shareCookies: true`).
- Réduire la latence liée aux poignées de main TLS répétées est important.

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| curl_share: shared DNS/TLS/connections | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 2 |
| DNS pinning (resolve) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 2 |
| IPv4/IPv6 selection | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 2 |
| Network interface binding | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 2 |
| **Total** | **4/4** | 1/4 | 3/4 | 0/4 | 0/4 | 0/4 | 0/4 | 4/4 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Share.md) · [🇬🇧 English](../en/Feature-Share.md) · [🇩🇪 Deutsch](../de/Feature-Share.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Share.md) · [🇮🇹 Italiano](../it/Feature-Share.md)
