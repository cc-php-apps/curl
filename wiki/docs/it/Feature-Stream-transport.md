[🇷🇺 Русский](../ru/Feature-Stream-transport.md) · [🇬🇧 English](../en/Feature-Stream-transport.md) · [🇩🇪 Deutsch](../de/Feature-Stream-transport.md) · [🇫🇷 Français](../fr/Feature-Stream-transport.md) · [🇪🇸 Español](../es/Feature-Stream-transport.md) · **🇮🇹 Italiano**

# Trasporto senza ext-curl

## Perché

Alcuni hosting disattivano l'estensione cURL. `StreamHandler` esegue le stesse richieste tramite il wrapper di stream di PHP (`http://`, `https://`) con la stessa API, TLS rigoroso, proxy, Basic/Bearer, limite di dimensione, avanzamento e scrittura in streaming. Le funzioni che il wrapper non sa gestire in sicurezza (SOCKS, Digest, NTLM) vengono rifiutate esplicitamente invece di essere eseguite in silenzio in modo insicuro.

## Come usarlo

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Stream\StreamHandler;

$client = Client::create()->withHandler(new StreamHandler());

$client->request('https://api.example.com/report.csv')
    ->withSink('/tmp/report.csv')
    ->withMaxResponseSize(50 * 1024 * 1024)
    ->get();
```

## Ciclo di vita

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

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Transport without ext-curl | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | pari: 5 |
| **Totale** | **1/1** | **1/1** | **1/1** | **1/1** | 0/1 | 0/1 | **1/1** | 0/1 | pari: 5 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Stream-transport.md) · [🇬🇧 English](../en/Feature-Stream-transport.md) · [🇩🇪 Deutsch](../de/Feature-Stream-transport.md) · [🇫🇷 Français](../fr/Feature-Stream-transport.md) · [🇪🇸 Español](../es/Feature-Stream-transport.md) · **🇮🇹 Italiano**
