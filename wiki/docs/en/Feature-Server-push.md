[🇷🇺 Русский](../ru/Feature-Server-push.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Server-push.md) · [🇫🇷 Français](../fr/Feature-Server-push.md) · [🇪🇸 Español](../es/Feature-Server-push.md) · [🇮🇹 Italiano](../it/Feature-Server-push.md)

# HTTP/2 server push

## Why

An HTTP/2 server can proactively push resources related to a request (stylesheets for a page, related API entities), saving round trips. `Pool::acceptServerPush()` enables multiplexing and push handling: every accepted resource is returned as a separate result keyed `push:<URL>`. A push from a foreign origin (different scheme, host or port) is always refused; your filter decides the rest.

## How to use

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

## Lifecycle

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

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP/2 server push | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | tie: 3 |
| HTTP/2 | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | tie: 6 |
| **Total** | **2/2** | 1/2 | **2/2** | **2/2** | 1/2 | 1/2 | 0/2 | 1/2 | tie: 3 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Server-push.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Server-push.md) · [🇫🇷 Français](../fr/Feature-Server-push.md) · [🇪🇸 Español](../es/Feature-Server-push.md) · [🇮🇹 Italiano](../it/Feature-Server-push.md)
