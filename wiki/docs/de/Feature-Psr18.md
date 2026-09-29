[🇷🇺 Русский](../ru/Feature-Psr18.md) · [🇬🇧 English](../en/Feature-Psr18.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Psr18.md) · [🇪🇸 Español](../es/Feature-Psr18.md) · [🇮🇹 Italiano](../it/Feature-Psr18.md)

# PSR-18-Client

## Wozu

Viele SDKs und Frameworks akzeptieren jeden `Psr\Http\Client\ClientInterface`. Der Adapter `Psr18Client` bindet die gesamte Pipeline des Pakets (Wiederholungen, Weiterleitungen, SSRF-Schutz, Maskierung von Geheimnissen) ohne Umbau an solchen Code an: Eine PSR-7-Anfrage wird in die interne umgewandelt, die Antwort über Ihre PSR-17-Fabriken zurück in PSR-7. Netzwerkfehler werden als `NetworkExceptionInterface`, Anfragefehler als `RequestExceptionInterface` geworfen.

## Verwendung

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Psr18\Psr18Client;

// Factories are discovered automatically (nyholm, guzzle, laminas, slim, httpsoft)…
$psr18 = Psr18Client::discover(Client::create());

// …or passed explicitly.
$psr18 = new Psr18Client(Client::create(), $responseFactory, $streamFactory);

$response = $psr18->sendRequest($requestFactory->createRequest('GET', 'https://api.example.com/'));
```

## Lebenszyklus

```mermaid
flowchart LR
    A[PSR-7 RequestInterface] --> B[Psr18Client: to internal Request]
    B --> C[Client pipeline: retries, redirects, SSRF]
    C -->|response| D[ResponseFactory + StreamFactory]
    D --> E[PSR-7 ResponseInterface]
    C -->|network failure| F[NetworkError]
    C -->|request error| G[RequestError]
```

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| PSR-18 client | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | Gleichstand: 5 |
| Promises / async API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | Gleichstand: 4 |
| **Gesamt** | **2/2** | **2/2** | **2/2** | 1/2 | **2/2** | 0/2 | 0/2 | 0/2 | Gleichstand: 4 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Psr18.md) · [🇬🇧 English](../en/Feature-Psr18.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Psr18.md) · [🇪🇸 Español](../es/Feature-Psr18.md) · [🇮🇹 Italiano](../it/Feature-Psr18.md)
