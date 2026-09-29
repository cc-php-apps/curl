[🇷🇺 Русский](../ru/Feature-Server-push.md) · [🇬🇧 English](../en/Feature-Server-push.md) · [🇩🇪 Deutsch](../de/Feature-Server-push.md) · [🇫🇷 Français](../fr/Feature-Server-push.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Server-push.md)

# HTTP/2 server push

## Por qué

Un servidor HTTP/2 puede enviar por adelantado recursos relacionados con una petición (hojas de estilo de una página, entidades relacionadas de la API) y ahorrar viajes de ida y vuelta. `Pool::acceptServerPush()` activa la multiplexación y la recepción de push: cada recurso aceptado se devuelve como resultado aparte con la clave `push:<URL>`. Un push de un origen ajeno (otro esquema, host o puerto) se rechaza siempre; su filtro decide el resto.

## Cómo usarlo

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

## Ciclo de vida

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

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP/2 server push | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | empate: 3 |
| HTTP/2 | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | empate: 6 |
| **Total** | **2/2** | 1/2 | **2/2** | **2/2** | 1/2 | 1/2 | 0/2 | 1/2 | empate: 3 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Server-push.md) · [🇬🇧 English](../en/Feature-Server-push.md) · [🇩🇪 Deutsch](../de/Feature-Server-push.md) · [🇫🇷 Français](../fr/Feature-Server-push.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Server-push.md)
