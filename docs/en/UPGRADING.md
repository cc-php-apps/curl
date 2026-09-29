[🇷🇺 Русский](../../UPGRADING.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/UPGRADING.md) · [🇫🇷 Français](../fr/UPGRADING.md) · [🇪🇸 Español](../es/UPGRADING.md) · [🇮🇹 Italiano](../it/UPGRADING.md)

# Upgrade guide

The package follows [SemVer](https://semver.org/): within a major version
changes are backward compatible; additive features ship in minor releases without
breaking the API.

## To 1.3

The release is additive; no changes to application code are required:

```bash
composer update cloud-castle/curl
```

- Added PSR interface dependencies (`psr/http-client`, `psr/http-factory`,
  `psr/http-message`, `psr/log`, `psr/simple-cache`) — contracts only, without
  implementations.
- `Pool` gained a non-blocking mode (`tick()`/`isIdle()`). While it is running,
  the blocking `send()`/`stream()` of the same pool throw a `LogicException` —
  use one mode per run.
- The standard client (`Client::create`) now also shares the connection cache.
  If you need the previous behavior, pass your own `ShareHandle` in `RequestOptions`.
- Streaming download to a file sets `CURLOPT_BUFFERSIZE` = 256 KiB; a custom
  value can still be set via raw cURL options.

## To 1.0

The first stable release. The public API is frozen:

- `CloudCastle\Curl\Curl` — the static facade (`to`, `pool`, `client`, `use`, `reset`).
- `CloudCastle\Curl\Client` — a configurable client (`create`, `request`, `send`,
  `pool`, `with*`).
- `CloudCastle\Curl\PendingRequest` — the fluent request builder (`with*`,
  `get`/`post`/`put`/`patch`/`delete`/`head`/`options`, `send`, `build`,
  `toCurlCommand`).
- `CloudCastle\Curl\Response`, `Request`, `Body`, `Headers`, `Uri`, `RequestOptions`,
  `Timing`, `Pool`, `PoolResult`, `ShareHandle`, `Proxy`, `Tls`, `Auth`,
  `HttpMethod`, `HttpVersion`, `CurlCommandExporter`.
- The `Cookie\*`, `Middleware\*`, `Retry\*`, `Security\*`, `Handler\*`,
  `Exception\*`, `Contract\*` subsystems.

Upgrading within 1.x is safe:

```bash
composer update cloud-castle/curl
```

`Handler\MockHandler` and `Handler\CurlHandler` implement
`Contract\HandlerInterface` — swap the transport via `Client::withHandler()`.

---

[🇷🇺 Русский](../../UPGRADING.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/UPGRADING.md) · [🇫🇷 Français](../fr/UPGRADING.md) · [🇪🇸 Español](../es/UPGRADING.md) · [🇮🇹 Italiano](../it/UPGRADING.md)
