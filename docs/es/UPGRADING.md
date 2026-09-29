[🇷🇺 Русский](../../UPGRADING.md) · [🇬🇧 English](../en/UPGRADING.md) · [🇩🇪 Deutsch](../de/UPGRADING.md) · [🇫🇷 Français](../fr/UPGRADING.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/UPGRADING.md)

# Guía de actualización

El paquete sigue [SemVer](https://semver.org/lang/es/): dentro de una versión mayor
los cambios son retrocompatibles; las capacidades aditivas se publican en versiones
minor sin romper la API.

## A 1.3

La versión es aditiva; no se requieren cambios en el código de la aplicación:

```bash
composer update cloud-castle/curl
```

- Se añaden como dependencias las interfaces PSR (`psr/http-client`, `psr/http-factory`,
  `psr/http-message`, `psr/log`, `psr/simple-cache`): solo contratos, sin
  implementaciones.
- `Pool` incorpora un modo no bloqueante (`tick()`/`isIdle()`). Mientras está en curso,
  los métodos bloqueantes `send()`/`stream()` del mismo pool lanzan `LogicException`:
  use un único modo por ejecución.
- El cliente estándar (`Client::create`) ahora también comparte la caché de conexiones.
  Si necesita el comportamiento anterior, pase su propio `ShareHandle` en `RequestOptions`.
- La descarga en streaming a un archivo establece `CURLOPT_BUFFERSIZE` = 256 KiB; su
  propio valor se sigue pudiendo indicar mediante el paso directo de opciones de cURL.

## A 1.0

Primera versión estable. La API pública queda fijada:

- `CloudCastle\Curl\Curl`: fachada estática (`to`, `pool`, `client`, `use`, `reset`).
- `CloudCastle\Curl\Client`: cliente configurable (`create`, `request`, `send`,
  `pool`, `with*`).
- `CloudCastle\Curl\PendingRequest`: constructor fluido de peticiones (`with*`,
  `get`/`post`/`put`/`patch`/`delete`/`head`/`options`, `send`, `build`,
  `toCurlCommand`).
- `CloudCastle\Curl\Response`, `Request`, `Body`, `Headers`, `Uri`, `RequestOptions`,
  `Timing`, `Pool`, `PoolResult`, `ShareHandle`, `Proxy`, `Tls`, `Auth`,
  `HttpMethod`, `HttpVersion`, `CurlCommandExporter`.
- Subsistemas `Cookie\*`, `Middleware\*`, `Retry\*`, `Security\*`, `Handler\*`,
  `Exception\*`, `Contract\*`.

La actualización dentro de 1.x es segura:

```bash
composer update cloud-castle/curl
```

`Handler\MockHandler` y `Handler\CurlHandler` implementan
`Contract\HandlerInterface`: sustituya el transporte mediante `Client::withHandler()`.

---

[🇷🇺 Русский](../../UPGRADING.md) · [🇬🇧 English](../en/UPGRADING.md) · [🇩🇪 Deutsch](../de/UPGRADING.md) · [🇫🇷 Français](../fr/UPGRADING.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/UPGRADING.md)
