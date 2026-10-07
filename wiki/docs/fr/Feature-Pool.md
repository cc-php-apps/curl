[🇷🇺 Русский](../ru/Feature-Pool.md) · [🇬🇧 English](../en/Feature-Pool.md) · [🇩🇪 Deutsch](../de/Feature-Pool.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Pool.md) · [🇮🇹 Italiano](../it/Feature-Pool.md)

# Pool parallèle

Le pool exécute simultanément des requêtes indépendantes en s’appuyant sur
`curl_multi`, tout en maintenant au plus `concurrency` échanges actifs à la fois.
Un emplacement est libéré dès qu’une requête se termine et immédiatement occupé
par la suivante dans la file d’attente — on obtient ainsi un débit maximal sans
avalanche de connexions simultanées. L’échec d’une requête n’interrompt pas les
autres : le résultat de chacune est indépendant (`PoolResult`).

Avant d’être ajoutée, chaque requête passe par la [protection contre les SSRF](Feature-Ssrf.md).
La file est consommée par l’appel à `send()` — le pool est alors prêt pour un nouveau lot de requêtes.

```php
use CloudCastle\Curl\Curl;

$pool = Curl::pool(concurrency: 20);

foreach ($urls as $key => $url) {
    $pool->add($key, Curl::request($url)->build());
}

foreach ($pool->send() as $key => $result) {
    if ($result->isFulfilled()) {
        echo $key, ': ', $result->responseOrThrow()->status(), PHP_EOL;
    } else {
        echo $key, ' — erreur : ', $result->error()?->getMessage(), PHP_EOL;
    }
}
```

## Cycle de vie

```mermaid
flowchart TD
    A[add/addRequest : file d’attente] --> B[send / stream]
    B --> C[curl_multi_init + réception du server push, si activée]
    C --> D[fill : occuper les emplacements libres ≤ concurrency]
    D --> E{échanges actifs ?}
    E -->|oui| F[curl_multi_exec + select]
    F --> G[info_read : terminés]
    G --> H[complete : construire le PoolResult]
    H --> J[fournir le résultat via le générateur]
    J --> D
    E -->|non| I[libérer les descripteurs, terminer]
```

## Fenêtre de concurrence

Le nombre d’échanges simultanés ne dépasse jamais `concurrency`, quelle que soit
la taille de la file. Cela protège à la fois le client et le serveur contre la
surcharge ; la valeur se choisit en fonction du débit disponible et des limites
du destinataire.

## Résultats au fil de l’eau

`stream()` est un générateur qui fournit les paires « clé → `PoolResult` » dans
l’ordre d’achèvement, sans accumuler toutes les réponses en mémoire ; `send()`
les rassemble dans un tableau. Une sortie anticipée de la boucle libère
correctement les descripteurs non terminés.

## HTTP/2 server push

`acceptServerPush()` active le multiplexage et la réception des ressources que le
serveur pousse de lui-même : chaque ressource acceptée est fournie comme un
résultat distinct avec la clé `push:<URL>`. Pour en savoir plus, voir
[HTTP/2 server push](Feature-Server-push.md).

## Intégration dans une boucle d’événements

`tick()` effectue une seule étape non bloquante de l’échange : il transmet les
données déjà prêtes et renvoie immédiatement les résultats terminés au cours de
cette étape. Le pool fonctionne ainsi au sein de n’importe quelle boucle
d’événements (ReactPHP, Revolt/Amp, minuteries Swoole) sans blocage ; `isIdle()`
indique que la file est vide et que l’exécution est terminée. Tant qu’une
exécution non bloquante est en cours, les appels bloquants `send()`/`stream()`
sont interdits (`LogicException`).

```php
$loop->addPeriodicTimer(0.001, function () use ($pool): void {
    foreach ($pool->tick() as $key => $result) {
        handle($key, $result);
    }
});
```

```mermaid
flowchart LR
    A[tick] --> B{exécution en cours ?}
    B -->|non| C[récupérer la file, fill]
    B -->|oui| D[curl_multi_exec + select 0 s]
    C --> D
    D --> E[terminés → PoolResult, fill]
    E --> F{échanges restants ?}
    F -->|oui| G[renvoyer les résultats prêts]
    F -->|non| H[fermer le descripteur multi, isIdle = true]
    H --> G
```

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Concurrent requests (curl_multi) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | égalité : 7 |
| Concurrency window | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | égalité : 4 |
| Pool results as they complete | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | égalité : 5 |
| Promises / async API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | égalité : 4 |
| HTTP/2 server push | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | égalité : 3 |
| Non-blocking tick for event loops | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | égalité : 3 |
| **Total** | **6/6** | 5/6 | **6/6** | 3/6 | 2/6 | 3/6 | 1/6 | 2/6 | égalité : 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Pool.md) · [🇬🇧 English](../en/Feature-Pool.md) · [🇩🇪 Deutsch](../de/Feature-Pool.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Pool.md) · [🇮🇹 Italiano](../it/Feature-Pool.md)
