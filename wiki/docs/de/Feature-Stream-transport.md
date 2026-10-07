[🇷🇺 Русский](../ru/Feature-Stream-transport.md) · [🇬🇧 English](../en/Feature-Stream-transport.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Stream-transport.md) · [🇪🇸 Español](../es/Feature-Stream-transport.md) · [🇮🇹 Italiano](../it/Feature-Stream-transport.md)

# Transport ohne ext-curl

## Wozu

Manche Hoster deaktivieren die cURL-Erweiterung. `StreamHandler` führt dieselben Anfragen über den PHP-Stream-Wrapper (`http://`, `https://`) aus — mit derselben API, strengem TLS, Proxys, Basic/Bearer, Größenlimit, Fortschritt und Streaming-Ausgabe. Funktionen, die der Wrapper nicht sicher beherrscht (SOCKS, Digest, NTLM), werden ausdrücklich abgelehnt statt stillschweigend unsicher ausgeführt.

## Verwendung

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Stream\StreamHandler;

$client = Client::create()->withHandler(new StreamHandler());

$client->request('https://api.example.com/report.csv')
    ->withSink('/tmp/report.csv')
    ->withMaxResponseSize(50 * 1024 * 1024)
    ->get();
```

## Lebenszyklus

```mermaid
flowchart TD
    A[Request] --> B[StreamContextFactory: method, headers, body, TLS, proxy, auth]
    B -->|SOCKS/Digest/NTLM| X[RequestException]
    B --> C[fopen with stream context]
    C -->|failure| D[NetworkException with redaction]
    C --> E[response headers from wrapper_data]
    E --> F[read in chunks: limit, progress, sink]
    F -->|timeout| G[TimeoutException]
    F --> H[Response + Timing]
```

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Transport without ext-curl | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | Gleichstand: 5 |
| **Gesamt** | **1/1** | **1/1** | **1/1** | **1/1** | 0/1 | 0/1 | **1/1** | 0/1 | Gleichstand: 5 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Stream-transport.md) · [🇬🇧 English](../en/Feature-Stream-transport.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Stream-transport.md) · [🇪🇸 Español](../es/Feature-Stream-transport.md) · [🇮🇹 Italiano](../it/Feature-Stream-transport.md)
