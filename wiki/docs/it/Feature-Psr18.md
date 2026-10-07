[🇷🇺 Русский](../ru/Feature-Psr18.md) · [🇬🇧 English](../en/Feature-Psr18.md) · [🇩🇪 Deutsch](../de/Feature-Psr18.md) · [🇫🇷 Français](../fr/Feature-Psr18.md) · [🇪🇸 Español](../es/Feature-Psr18.md) · **🇮🇹 Italiano**

# Client PSR-18

## Perché

Molti SDK e framework accettano qualsiasi `Psr\Http\Client\ClientInterface`. L'adattatore `Psr18Client` collega l'intera pipeline del pacchetto (tentativi, reindirizzamenti, protezione SSRF, mascheramento dei segreti) a tale codice senza riscriverlo: la richiesta PSR-7 viene convertita in quella interna e la risposta torna PSR-7 tramite le vostre factory PSR-17. I guasti di rete sollevano `NetworkExceptionInterface`, gli errori di richiesta `RequestExceptionInterface`.

## Come usarlo

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Psr18\Psr18Client;

// Factories are discovered automatically (nyholm, guzzle, laminas, slim, httpsoft)…
$psr18 = Psr18Client::discover(Client::create());

// …or passed explicitly.
$psr18 = new Psr18Client(Client::create(), $responseFactory, $streamFactory);

$response = $psr18->sendRequest($requestFactory->createRequest('GET', 'https://api.example.com/'));
```

## Ciclo di vita

```mermaid
flowchart LR
    A[PSR-7 RequestInterface] --> B[Psr18Client: to internal Request]
    B --> C[Client pipeline: retries, redirects, SSRF]
    C -->|response| D[ResponseFactory + StreamFactory]
    D --> E[PSR-7 ResponseInterface]
    C -->|network failure| F[NetworkError]
    C -->|request error| G[RequestError]
```

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| PSR-18 client | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | pari: 5 |
| Promises / async API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | pari: 4 |
| **Totale** | **2/2** | **2/2** | **2/2** | 1/2 | **2/2** | 0/2 | 0/2 | 0/2 | pari: 4 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Psr18.md) · [🇬🇧 English](../en/Feature-Psr18.md) · [🇩🇪 Deutsch](../de/Feature-Psr18.md) · [🇫🇷 Français](../fr/Feature-Psr18.md) · [🇪🇸 Español](../es/Feature-Psr18.md) · **🇮🇹 Italiano**
