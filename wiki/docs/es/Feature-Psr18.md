[🇷🇺 Русский](../ru/Feature-Psr18.md) · [🇬🇧 English](../en/Feature-Psr18.md) · [🇩🇪 Deutsch](../de/Feature-Psr18.md) · [🇫🇷 Français](../fr/Feature-Psr18.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Psr18.md)

# Cliente PSR-18

## Por qué

Muchos SDK y frameworks aceptan cualquier `Psr\Http\Client\ClientInterface`. El adaptador `Psr18Client` conecta todo el pipeline del paquete (reintentos, redirecciones, protección SSRF, enmascarado de secretos) a ese código sin reescribirlo: la petición PSR-7 se convierte en la interna y la respuesta vuelve a PSR-7 mediante sus fábricas PSR-17. Los fallos de red se lanzan como `NetworkExceptionInterface` y los errores de petición como `RequestExceptionInterface`.

## Cómo usarlo

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Psr18\Psr18Client;

// Factories are discovered automatically (nyholm, guzzle, laminas, slim, httpsoft)…
$psr18 = Psr18Client::discover(Client::create());

// …or passed explicitly.
$psr18 = new Psr18Client(Client::create(), $responseFactory, $streamFactory);

$response = $psr18->sendRequest($requestFactory->createRequest('GET', 'https://api.example.com/'));
```

## Ciclo de vida

```mermaid
flowchart LR
    A[PSR-7 RequestInterface] --> B[Psr18Client: to internal Request]
    B --> C[Client pipeline: retries, redirects, SSRF]
    C -->|response| D[ResponseFactory + StreamFactory]
    D --> E[PSR-7 ResponseInterface]
    C -->|network failure| F[NetworkError]
    C -->|request error| G[RequestError]
```

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| PSR-18 client | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | empate: 5 |
| Promises / async API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | empate: 4 |
| **Total** | **2/2** | **2/2** | **2/2** | 1/2 | **2/2** | 0/2 | 0/2 | 0/2 | empate: 4 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Psr18.md) · [🇬🇧 English](../en/Feature-Psr18.md) · [🇩🇪 Deutsch](../de/Feature-Psr18.md) · [🇫🇷 Français](../fr/Feature-Psr18.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Psr18.md)
