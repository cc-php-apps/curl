[🇷🇺 Русский](../ru/Feature-Fluent-API.md) · [🇬🇧 English](../en/Feature-Fluent-API.md) · [🇩🇪 Deutsch](../de/Feature-Fluent-API.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Fluent-API.md) · [🇮🇹 Italiano](../it/Feature-Fluent-API.md)

# API fluide de requête

`PendingRequest` est un constructeur immuable : chaque appel `with*` renvoie une
nouvelle instance sans modifier l’originale. Un modèle de requête peut ainsi être
réutilisé sans risque et reste sûr en contexte concurrent, par valeur.

```php
use CloudCastle\Curl\Curl;

$base = Curl::request('https://api.example.com')
    ->withBearerToken('jeton')
    ->withHeader('Accept', 'application/json')
    ->withTimeout(10.0);

// Déclinaisons sans effet sur $base.
$users  = $base->withQuery(['page' => 1])->get();
$create = $base->withJson(['name' => 'Ada'])->post();
```

Les méthodes terminales sont `get`, `post`, `put`, `patch`, `delete`, `head`,
`options`, `send` (elles effectuent l’échange) et `build` (renvoie une `Request`
immuable destinée au pool). Par ailleurs, `toCurlCommand()` affiche la commande
`curl` équivalente (avec masquage des secrets par défaut).

## Cycle de vie

```mermaid
flowchart LR
    A[Curl::request URL] --> B[PendingRequest]
    B -->|withHeader/withJson/…| B
    B -->|build| C[Request : immuable]
    B -->|get/post/…/send| D[Client.send]
    B -->|toCurlCommand| E[chaîne curl]
    C --> F[Pool]
    D --> G[Response]
```

## Pourquoi l’immuabilité

- Un modèle partagé (`$base`) ne peut pas être altéré par inadvertance dans une branche du code.
- Chaque `with*` documente exactement une modification.
- La valeur se met facilement en cache et se réutilise d’une requête à l’autre.

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Fluent request builder | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | égalité : 4 |
| URI templates (RFC 6570) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| IDN domains (punycode) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | égalité : 4 |
| Exceptions on 4xx/5xx | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | égalité : 4 |
| Raw cURL options | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | égalité : 7 |
| Delay before sending | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| **Total** | **7/7** | 5/7 | 5/7 | 1/7 | 1/7 | 1/7 | 4/7 | 1/7 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Fluent-API.md) · [🇬🇧 English](../en/Feature-Fluent-API.md) · [🇩🇪 Deutsch](../de/Feature-Fluent-API.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Fluent-API.md) · [🇮🇹 Italiano](../it/Feature-Fluent-API.md)
