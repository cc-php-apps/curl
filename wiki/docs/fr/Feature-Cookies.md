[🇷🇺 Русский](../ru/Feature-Cookies.md) · [🇬🇧 English](../en/Feature-Cookies.md) · [🇩🇪 Deutsch](../de/Feature-Cookies.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Cookies.md) · [🇮🇹 Italiano](../it/Feature-Cookies.md)

# Cookie (RFC 6265)

`CookieJar` analyse les en-têtes `Set-Cookie`, stocke les cookies en tenant compte
du domaine, du chemin, de la durée de vie et des attributs `Secure`/`HttpOnly`, puis
ajoute automatiquement les cookies correspondants aux requêtes sortantes. Il se
branche sur le client en tant que middleware.

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Cookie\CookieJar;

$jar = new CookieJar();
$client = Client::create()->withCookieJar($jar);

// Après la connexion, le serveur définit des cookies — ils sont conservés dans $jar…
$client->request('https://example.com/login')
    ->withForm(['user' => 'ada', 'pass' => '…'])
    ->post();

// …et sont automatiquement envoyés avec la requête suivante vers le même domaine.
$client->request('https://example.com/account')->get();
```

## Persistance

```php
$jar->saveTo('/var/data/cookies.json');   // conserver entre les exécutions
$jar->loadFrom('/var/data/cookies.json'); // restaurer

$jar->clearSession();  // supprimer uniquement les cookies de session
$jar->clear();         // vider le stockage
```

## Cycle de vie

```mermaid
flowchart TD
    A[réponse avec Set-Cookie] --> B[CookieJar : analyse et validation]
    B --> C{domaine/chemin/expiration valides ?}
    C -->|non| D[rejeter le cookie]
    C -->|oui| E[enregistrer dans le stockage]
    E --> F[requête suivante]
    F --> G[sélectionner les cookies par domaine/chemin/Secure]
    G --> H[ajouter l’en-tête Cookie]
    H --> I[envoi]
```

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Cookie jar (RFC 6265) | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ✅ | ✅ | égalité : 5 |
| Persisting cookies to a file | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | égalité : 3 |
| cookies.txt (Netscape) format | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | égalité : 2 |
| **Total** | **3/3** | 2/3 | 0/3 | 1/3 | 0/3 | **3/3** | 1/3 | 3/3 | égalité : 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Cookies.md) · [🇬🇧 English](../en/Feature-Cookies.md) · [🇩🇪 Deutsch](../de/Feature-Cookies.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Cookies.md) · [🇮🇹 Italiano](../it/Feature-Cookies.md)
