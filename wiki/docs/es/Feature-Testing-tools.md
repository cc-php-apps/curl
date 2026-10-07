[🇷🇺 Русский](../ru/Feature-Testing-tools.md) · [🇬🇧 English](../en/Feature-Testing-tools.md) · [🇩🇪 Deutsch](../de/Feature-Testing-tools.md) · [🇫🇷 Français](../fr/Feature-Testing-tools.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Testing-tools.md)

# Herramientas de pruebas

## Manejador simulado

`MockHandler` sustituye el transporte: devuelve respuestas predefinidas (o lanza
excepciones) sin salir a la red. Se conserva el orden de los resultados y las
peticiones recibidas pueden comprobarse.

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Handler\MockHandler;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Headers;

$mock = (new MockHandler())->append(
    new Response(200, 'OK', new Headers(), '{"ok":true}'),
    new Response(500, 'Server Error', new Headers(), ''),
);

$client = Client::create()->withHandler($mock);

$first = $client->request('https://api.example.com/ping')->get();

// Aserciones sobre la petición enviada
$sent = $mock->lastRequest();
echo $sent?->method();          // GET
echo $mock->remaining();        // 1 (queda una respuesta preparada)
```

El resultado también puede ser un callback `callable(Request): Response`, para
respuestas dinámicas que dependen de la petición.

## Exportación a un comando `curl`

`toCurlCommand()` imprime el comando `curl` equivalente: resulta útil para depurar
y reproducir un error en el terminal. Los secretos se enmascaran por defecto.

```php
echo Curl::request('https://api.example.com/orders')
    ->withBearerToken('secreto')
    ->withJson(['status' => 'paid'])
    ->toCurlCommand();
// curl -X POST -H 'Authorization: Bearer ***' -H 'Content-Type: application/json' -d '…' 'https://…'
```

## Ciclo de vida

```mermaid
flowchart TD
    A[MockHandler.append respuestas/excepciones] --> B[Client.withHandler]
    B --> C[request → send]
    C --> D[MockHandler.handle: devolver el siguiente resultado]
    D --> E[petición registrada en received]
    E --> F[comprobaciones: lastRequest / received / remaining]
```

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Mock handler for tests | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 3 |
| HAR replay | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| HAR export | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Request history | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | empate: 4 |
| Export as a curl command | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| Verbose exchange log | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | empate: 3 |
| **Total** | **6/6** | 3/6 | 4/6 | 1/6 | 0/6 | 1/6 | 0/6 | 1/6 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Testing-tools.md) · [🇬🇧 English](../en/Feature-Testing-tools.md) · [🇩🇪 Deutsch](../de/Feature-Testing-tools.md) · [🇫🇷 Français](../fr/Feature-Testing-tools.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Testing-tools.md)
