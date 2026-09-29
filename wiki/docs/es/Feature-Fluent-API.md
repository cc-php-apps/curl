[🇷🇺 Русский](../ru/Feature-Fluent-API.md) · [🇬🇧 English](../en/Feature-Fluent-API.md) · [🇩🇪 Deutsch](../de/Feature-Fluent-API.md) · [🇫🇷 Français](../fr/Feature-Fluent-API.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Fluent-API.md)

# API fluida de peticiones

`PendingRequest` es un constructor inmutable (immutable): cada llamada `with*`
devuelve una nueva instancia sin modificar la original. Esto hace que la plantilla
de petición sea segura para reutilizarse y segura entre hilos por valor.

```php
use CloudCastle\Curl\Curl;

$base = Curl::request('https://api.example.com')
    ->withBearerToken('token')
    ->withHeader('Accept', 'application/json')
    ->withTimeout(10.0);

// Ramificación sin afectar a $base.
$users  = $base->withQuery(['page' => 1])->get();
$create = $base->withJson(['name' => 'Ada'])->post();
```

Los métodos terminales son `get`, `post`, `put`, `patch`, `delete`, `head`,
`options`, `send` (ejecutan el intercambio) y `build` (devuelve un `Request`
inmutable para el pool). Aparte, `toCurlCommand()` imprime el comando `curl`
equivalente (por defecto, con los secretos enmascarados).

## Ciclo de vida

```mermaid
flowchart LR
    A[Curl::request URL] --> B[PendingRequest]
    B -->|withHeader/withJson/…| B
    B -->|build| C[Request: inmutable]
    B -->|get/post/…/send| D[Client.send]
    B -->|toCurlCommand| E[cadena curl]
    C --> F[Pool]
    D --> G[Response]
```

## Por qué la inmutabilidad

- La plantilla común (`$base`) no puede estropearse accidentalmente en una rama del código.
- Cada `with*` documenta exactamente un cambio.
- El valor es fácil de almacenar en caché y reutilizar entre peticiones.

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Fluent request builder | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Base URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | empate: 4 |
| URI templates (RFC 6570) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| IDN domains (punycode) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | empate: 4 |
| Exceptions on 4xx/5xx | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | empate: 4 |
| Raw cURL options | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | empate: 7 |
| Delay before sending | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| **Total** | **7/7** | 5/7 | 5/7 | 1/7 | 1/7 | 1/7 | 4/7 | 1/7 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Fluent-API.md) · [🇬🇧 English](../en/Feature-Fluent-API.md) · [🇩🇪 Deutsch](../de/Feature-Fluent-API.md) · [🇫🇷 Français](../fr/Feature-Fluent-API.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Fluent-API.md)
