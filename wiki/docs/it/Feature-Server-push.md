[🇷🇺 Русский](../ru/Feature-Server-push.md) · [🇬🇧 English](../en/Feature-Server-push.md) · [🇩🇪 Deutsch](../de/Feature-Server-push.md) · [🇫🇷 Français](../fr/Feature-Server-push.md) · [🇪🇸 Español](../es/Feature-Server-push.md) · **🇮🇹 Italiano**

# HTTP/2 server push

## Perché

Un server HTTP/2 può inviare in anticipo risorse collegate a una richiesta (fogli di stile di una pagina, entità API correlate) risparmiando round trip. `Pool::acceptServerPush()` abilita il multiplexing e la ricezione dei push: ogni risorsa accettata viene restituita come risultato separato con chiave `push:<URL>`. Un push da un'origine estranea (schema, host o porta diversi) viene sempre rifiutato; il resto lo decide il vostro filtro.

## Come usarlo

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

## Ciclo di vita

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

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP/2 server push | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | pari: 3 |
| HTTP/2 | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | pari: 6 |
| **Totale** | **2/2** | 1/2 | **2/2** | **2/2** | 1/2 | 1/2 | 0/2 | 1/2 | pari: 3 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Server-push.md) · [🇬🇧 English](../en/Feature-Server-push.md) · [🇩🇪 Deutsch](../de/Feature-Server-push.md) · [🇫🇷 Français](../fr/Feature-Server-push.md) · [🇪🇸 Español](../es/Feature-Server-push.md) · **🇮🇹 Italiano**
