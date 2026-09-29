[🇷🇺 Русский](../ru/Feature-Testing-tools.md) · [🇬🇧 English](../en/Feature-Testing-tools.md) · [🇩🇪 Deutsch](../de/Feature-Testing-tools.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Testing-tools.md) · [🇮🇹 Italiano](../it/Feature-Testing-tools.md)

# Outils de test

## Gestionnaire factice (mock)

`MockHandler` remplace le transport : il renvoie des réponses prédéfinies (ou lève
des exceptions) sans accéder au réseau. L’ordre des résultats est préservé et les
requêtes reçues peuvent être vérifiées.

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Handler\MockHandler;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Headers;

$mock = (new MockHandler())->append(
    new Response(200, 'OK', new Headers(), '{"ok":true}'),
    new Response(500, 'Server Error', new Headers(), ''),
);

$client = Client::create()->withHandler($mock);

$first = $client->request('https://api.example.com/ping')->get();

// Assertions sur la requête envoyée
$sent = $mock->lastRequest();
echo $sent?->method();          // GET
echo $mock->remaining();        // 1 (il reste une réponse préparée)
```

Un résultat peut également être un callback `callable(Request): Response` — pour
des réponses dynamiques qui dépendent de la requête.

## Export en commande `curl`

`toCurlCommand()` affiche la commande `curl` équivalente — pratique pour le
débogage et pour reproduire un bogue dans le terminal. Les secrets sont masqués
par défaut.

```php
echo Curl::request('https://api.example.com/orders')
    ->withBearerToken('secret')
    ->withJson(['status' => 'paid'])
    ->toCurlCommand();
// curl -X POST -H 'Authorization: Bearer ***' -H 'Content-Type: application/json' -d '…' 'https://…'
```

## Cycle de vie

```mermaid
flowchart TD
    A[MockHandler.append réponses/exceptions] --> B[Client.withHandler]
    B --> C[request → send]
    C --> D[MockHandler.handle : renvoyer le résultat suivant]
    D --> E[requête enregistrée dans received]
    E --> F[vérifications : lastRequest / received / remaining]
```

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Mock handler for tests | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 3 |
| HAR replay | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| HAR export | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Request history | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | égalité : 4 |
| Export as a curl command | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| Verbose exchange log | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | égalité : 3 |
| **Total** | **6/6** | 3/6 | 4/6 | 1/6 | 0/6 | 1/6 | 0/6 | 1/6 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Testing-tools.md) · [🇬🇧 English](../en/Feature-Testing-tools.md) · [🇩🇪 Deutsch](../de/Feature-Testing-tools.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Testing-tools.md) · [🇮🇹 Italiano](../it/Feature-Testing-tools.md)
