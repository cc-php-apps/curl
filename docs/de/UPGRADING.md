[🇷🇺 Русский](../../UPGRADING.md) · [🇬🇧 English](../en/UPGRADING.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/UPGRADING.md) · [🇪🇸 Español](../es/UPGRADING.md) · [🇮🇹 Italiano](../it/UPGRADING.md)

# Upgrade-Anleitung

Das Paket folgt [SemVer](https://semver.org/lang/de/): Innerhalb einer
Major-Version sind Änderungen abwärtskompatibel; additive Funktionen erscheinen
in Minor-Releases, ohne die API zu brechen.

## Auf 1.3

Das Release ist additiv, Änderungen am Anwendungscode sind nicht erforderlich:

```bash
composer update cloud-castle/curl
```

- Als Abhängigkeiten wurden die PSR-Schnittstellen (`psr/http-client`,
  `psr/http-factory`, `psr/http-message`, `psr/log`, `psr/simple-cache`)
  hinzugefügt — nur Verträge, ohne Implementierungen.
- `Pool` hat einen nicht blockierenden Modus erhalten (`tick()`/`isIdle()`).
  Solange dieser läuft, werfen die blockierenden Methoden `send()`/`stream()`
  desselben Pools eine `LogicException` — verwenden Sie pro Durchlauf nur einen
  Modus.
- Der Standard-Client (`Client::create`) teilt jetzt auch den
  Verbindungscache. Wenn Sie das bisherige Verhalten benötigen, übergeben Sie
  Ihr eigenes `ShareHandle` in `RequestOptions`.
- Der Streaming-Download in eine Datei setzt `CURLOPT_BUFFERSIZE` = 256 KiB;
  ein eigener Wert lässt sich weiterhin über das Durchreichen von cURL-Optionen
  festlegen.

## Auf 1.0

Erstes stabiles Release. Die öffentliche API ist festgeschrieben:

- `CloudCastle\Curl\Curl` — statische Fassade (`to`, `pool`, `client`, `use`, `reset`).
- `CloudCastle\Curl\Client` — konfigurierbarer Client (`create`, `request`, `send`,
  `pool`, `with*`).
- `CloudCastle\Curl\PendingRequest` — Fluent Request Builder (`with*`,
  `get`/`post`/`put`/`patch`/`delete`/`head`/`options`, `send`, `build`,
  `toCurlCommand`).
- `CloudCastle\Curl\Response`, `Request`, `Body`, `Headers`, `Uri`, `RequestOptions`,
  `Timing`, `Pool`, `PoolResult`, `ShareHandle`, `Proxy`, `Tls`, `Auth`,
  `HttpMethod`, `HttpVersion`, `CurlCommandExporter`.
- Subsysteme `Cookie\*`, `Middleware\*`, `Retry\*`, `Security\*`, `Handler\*`,
  `Exception\*`, `Contract\*`.

Ein Update innerhalb von 1.x ist sicher:

```bash
composer update cloud-castle/curl
```

`Handler\MockHandler` und `Handler\CurlHandler` implementieren
`Contract\HandlerInterface` — tauschen Sie den Transport über
`Client::withHandler()` aus.

---

[🇷🇺 Русский](../../UPGRADING.md) · [🇬🇧 English](../en/UPGRADING.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/UPGRADING.md) · [🇪🇸 Español](../es/UPGRADING.md) · [🇮🇹 Italiano](../it/UPGRADING.md)
