[🇷🇺 Русский](../ru/Feature-Stream-transport.md) · [🇬🇧 English](../en/Feature-Stream-transport.md) · [🇩🇪 Deutsch](../de/Feature-Stream-transport.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Stream-transport.md) · [🇮🇹 Italiano](../it/Feature-Stream-transport.md)

# Transport sans ext-curl

## Pourquoi

Certains hébergeurs désactivent l'extension cURL. `StreamHandler` exécute les mêmes requêtes via le wrapper de flux PHP (`http://`, `https://`) avec la même API, un TLS strict, les proxys, Basic/Bearer, la limite de taille, la progression et l'écriture en flux. Les fonctions que le wrapper ne sait pas faire de façon sûre (SOCKS, Digest, NTLM) sont refusées explicitement plutôt qu'exécutées silencieusement de façon non sûre.

## Utilisation

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Stream\StreamHandler;

$client = Client::create()->withHandler(new StreamHandler());

$client->request('https://api.example.com/report.csv')
    ->withSink('/tmp/report.csv')
    ->withMaxResponseSize(50 * 1024 * 1024)
    ->get();
```

## Cycle de vie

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

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Transport without ext-curl | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | égalité : 5 |
| **Total** | **1/1** | **1/1** | **1/1** | **1/1** | 0/1 | 0/1 | **1/1** | 0/1 | égalité : 5 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Stream-transport.md) · [🇬🇧 English](../en/Feature-Stream-transport.md) · [🇩🇪 Deutsch](../de/Feature-Stream-transport.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Stream-transport.md) · [🇮🇹 Italiano](../it/Feature-Stream-transport.md)
