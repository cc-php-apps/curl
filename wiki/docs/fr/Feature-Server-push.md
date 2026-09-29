[🇷🇺 Русский](../ru/Feature-Server-push.md) · [🇬🇧 English](../en/Feature-Server-push.md) · [🇩🇪 Deutsch](../de/Feature-Server-push.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Server-push.md) · [🇮🇹 Italiano](../it/Feature-Server-push.md)

# HTTP/2 server push

## Pourquoi

Un serveur HTTP/2 peut pousser à l'avance des ressources liées à une requête (feuilles de style d'une page, entités d'API liées) et économiser des allers-retours. `Pool::acceptServerPush()` active le multiplexage et la réception des push : chaque ressource acceptée est renvoyée comme résultat distinct sous la clé `push:<URL>`. Un push d'une origine étrangère (autre schéma, hôte ou port) est toujours refusé ; votre filtre décide du reste.

## Utilisation

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\HttpVersion;

$client = Client::create();
$pool = $client->pool()->acceptServerPush(
    static fn (string $url, array $headers): bool => str_ends_with(parse_url($url, PHP_URL_PATH), '.css'),
);
$pool->addRequest($client->request('https://example.com/')->withHttpVersion(HttpVersion::Http2)->build());

foreach ($pool->send() as $key => $result) {
    echo $key, ' → ', $result->responseOrThrow()->status(), PHP_EOL; // 0 → 200, push:https://example.com/app.css → 200
}
```

## Cycle de vie

```mermaid
sequenceDiagram
    participant P as Pool
    participant S as HTTP/2 server
    P->>S: GET / (multiplexing)
    S-->>P: PUSH_PROMISE :path /app.css
    P->>P: same origin? filter?
    alt accepted
        P-->>S: CURL_PUSH_OK
        S-->>P: stream /app.css
        P->>P: result push:https://example.com/app.css
    else refused
        P-->>S: CURL_PUSH_DENY
    end
    S-->>P: response to GET /
```

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP/2 server push | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | égalité : 3 |
| HTTP/2 | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | égalité : 6 |
| **Total** | **2/2** | 1/2 | **2/2** | **2/2** | 1/2 | 1/2 | 0/2 | 1/2 | égalité : 3 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Server-push.md) · [🇬🇧 English](../en/Feature-Server-push.md) · [🇩🇪 Deutsch](../de/Feature-Server-push.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Server-push.md) · [🇮🇹 Italiano](../it/Feature-Server-push.md)
