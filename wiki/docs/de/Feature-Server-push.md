[🇷🇺 Русский](../ru/Feature-Server-push.md) · [🇬🇧 English](../en/Feature-Server-push.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Server-push.md) · [🇪🇸 Español](../es/Feature-Server-push.md) · [🇮🇹 Italiano](../it/Feature-Server-push.md)

# HTTP/2 Server Push

## Wozu

Ein HTTP/2-Server kann zu einer Anfrage gehörende Ressourcen vorab übertragen (Stylesheets zu einer Seite, verknüpfte API-Entitäten) und spart so Roundtrips. `Pool::acceptServerPush()` aktiviert Multiplexing und Push-Empfang: Jede angenommene Ressource wird als eigenes Ergebnis mit dem Schlüssel `push:<URL>` geliefert. Ein Push von fremder Herkunft (anderes Schema, anderer Host oder Port) wird immer abgelehnt; über den Rest entscheidet Ihr Filter.

## Verwendung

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

## Lebenszyklus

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

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP/2 server push | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 3 |
| HTTP/2 | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | Gleichstand: 6 |
| **Gesamt** | **2/2** | 1/2 | **2/2** | **2/2** | 1/2 | 1/2 | 0/2 | 1/2 | Gleichstand: 3 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Server-push.md) · [🇬🇧 English](../en/Feature-Server-push.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Server-push.md) · [🇪🇸 Español](../es/Feature-Server-push.md) · [🇮🇹 Italiano](../it/Feature-Server-push.md)
