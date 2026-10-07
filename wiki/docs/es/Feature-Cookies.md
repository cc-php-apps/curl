[🇷🇺 Русский](../ru/Feature-Cookies.md) · [🇬🇧 English](../en/Feature-Cookies.md) · [🇩🇪 Deutsch](../de/Feature-Cookies.md) · [🇫🇷 Français](../fr/Feature-Cookies.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Cookies.md)

# Cookie (RFC 6265)

`CookieJar` analiza las cabeceras `Set-Cookie`, almacena las cookies teniendo en
cuenta el dominio, la ruta, el tiempo de vida y los indicadores `Secure`/`HttpOnly`,
y añade automáticamente las cookies correspondientes a las peticiones salientes.
Se conecta al cliente como middleware.

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Cookie\CookieJar;

$jar = new CookieJar();
$client = Client::create()->withCookieJar($jar);

// Tras el inicio de sesión el servidor establecerá cookies: se guardarán en $jar…
$client->request('https://example.com/login')
    ->withForm(['user' => 'ada', 'pass' => '…'])
    ->post();

// …y se enviarán automáticamente con la siguiente petición al mismo dominio.
$client->request('https://example.com/account')->get();
```

## Persistencia

```php
$jar->saveTo('/var/data/cookies.json');   // guardar entre ejecuciones
$jar->loadFrom('/var/data/cookies.json'); // restaurar

$jar->clearSession();  // eliminar solo las cookies de sesión
$jar->clear();         // vaciar el almacén
```

## Ciclo de vida

```mermaid
flowchart TD
    A[respuesta con Set-Cookie] --> B[CookieJar: análisis y validación]
    B --> C{¿dominio/ruta/caducidad correctos?}
    C -->|no| D[descartar la cookie]
    C -->|sí| E[guardar en el almacén]
    E --> F[siguiente petición]
    F --> G[seleccionar cookies por dominio/ruta/Secure]
    G --> H[añadir la cabecera Cookie]
    H --> I[envío]
```

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Cookie jar (RFC 6265) | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ✅ | ✅ | empate: 5 |
| Persisting cookies to a file | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | empate: 3 |
| cookies.txt (Netscape) format | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | empate: 2 |
| **Total** | **3/3** | 2/3 | 0/3 | 1/3 | 0/3 | **3/3** | 1/3 | 3/3 | empate: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Cookies.md) · [🇬🇧 English](../en/Feature-Cookies.md) · [🇩🇪 Deutsch](../de/Feature-Cookies.md) · [🇫🇷 Français](../fr/Feature-Cookies.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Cookies.md)
