[🇷🇺 Русский](../ru/Feature-Psr18.md) · [🇬🇧 English](../en/Feature-Psr18.md) · [🇩🇪 Deutsch](../de/Feature-Psr18.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Psr18.md) · [🇮🇹 Italiano](../it/Feature-Psr18.md)

# Client PSR-18

## Pourquoi

De nombreux SDK et frameworks acceptent n'importe quel `Psr\Http\Client\ClientInterface`. L'adaptateur `Psr18Client` branche tout le pipeline du paquet (nouvelles tentatives, redirections, protection SSRF, masquage des secrets) sur ce code sans le réécrire : la requête PSR-7 est convertie en requête interne et la réponse repasse en PSR-7 via vos fabriques PSR-17. Les pannes réseau lèvent `NetworkExceptionInterface`, les erreurs de requête `RequestExceptionInterface`.

## Utilisation

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Psr18\Psr18Client;

// Factories are discovered automatically (nyholm, guzzle, laminas, slim, httpsoft)…
$psr18 = Psr18Client::discover(Client::create());

// …or passed explicitly.
$psr18 = new Psr18Client(Client::create(), $responseFactory, $streamFactory);

$response = $psr18->sendRequest($requestFactory->createRequest('GET', 'https://api.example.com/'));
```

## Cycle de vie

```mermaid
flowchart LR
    A[PSR-7 RequestInterface] --> B[Psr18Client: to internal Request]
    B --> C[Client pipeline: retries, redirects, SSRF]
    C -->|response| D[ResponseFactory + StreamFactory]
    D --> E[PSR-7 ResponseInterface]
    C -->|network failure| F[NetworkError]
    C -->|request error| G[RequestError]
```

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| PSR-18 client | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | égalité : 5 |
| Promises / async API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | égalité : 4 |
| **Total** | **2/2** | **2/2** | **2/2** | 1/2 | **2/2** | 0/2 | 0/2 | 0/2 | égalité : 4 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Psr18.md) · [🇬🇧 English](../en/Feature-Psr18.md) · [🇩🇪 Deutsch](../de/Feature-Psr18.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Psr18.md) · [🇮🇹 Italiano](../it/Feature-Psr18.md)
