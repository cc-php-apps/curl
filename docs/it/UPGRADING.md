[🇷🇺 Русский](../../UPGRADING.md) · [🇬🇧 English](../en/UPGRADING.md) · [🇩🇪 Deutsch](../de/UPGRADING.md) · [🇫🇷 Français](../fr/UPGRADING.md) · [🇪🇸 Español](../es/UPGRADING.md) · **🇮🇹 Italiano**

# Guida all’aggiornamento

Il pacchetto segue [SemVer](https://semver.org/lang/it/): all'interno di una versione major
le modifiche sono retrocompatibili; le funzionalità aggiuntive escono nelle release minor senza
rompere l'API.

## Verso la 1.3

Release additiva, non sono necessarie modifiche al codice dell'applicazione:

```bash
composer update cloud-castle/curl
```

- Aggiunte le dipendenze-interfacce PSR (`psr/http-client`, `psr/http-factory`,
  `psr/http-message`, `psr/log`, `psr/simple-cache`) — solo contratti, senza
  implementazioni.
- `Pool` ha ottenuto una modalità non bloccante (`tick()`/`isIdle()`). Finché è in corso,
  i metodi bloccanti `send()`/`stream()` dello stesso pool lanciano `LogicException` —
  usate una sola modalità per esecuzione.
- Il client standard (`Client::create`) ora condivide anche la cache delle connessioni.
  Se serve la modalità precedente, passate il vostro `ShareHandle` in `RequestOptions`.
- Il download in streaming su file imposta `CURLOPT_BUFFERSIZE` = 256 KiB; il vostro
  valore si imposta come prima tramite il passaggio diretto delle opzioni cURL.

## Verso la 1.0

Prima release stabile. L'API pubblica è fissata:

- `CloudCastle\Curl\Curl` — facade statica (`to`, `pool`, `client`, `use`, `reset`).
- `CloudCastle\Curl\Client` — client configurabile (`create`, `request`, `send`,
  `pool`, `with*`).
- `CloudCastle\Curl\PendingRequest` — builder fluente della richiesta (`with*`,
  `get`/`post`/`put`/`patch`/`delete`/`head`/`options`, `send`, `build`,
  `toCurlCommand`).
- `CloudCastle\Curl\Response`, `Request`, `Body`, `Headers`, `Uri`, `RequestOptions`,
  `Timing`, `Pool`, `PoolResult`, `ShareHandle`, `Proxy`, `Tls`, `Auth`,
  `HttpMethod`, `HttpVersion`, `CurlCommandExporter`.
- Sottosistemi `Cookie\*`, `Middleware\*`, `Retry\*`, `Security\*`, `Handler\*`,
  `Exception\*`, `Contract\*`.

L'aggiornamento all'interno della 1.x è sicuro:

```bash
composer update cloud-castle/curl
```

`Handler\MockHandler` e `Handler\CurlHandler` implementano
`Contract\HandlerInterface` — sostituite il trasporto tramite `Client::withHandler()`.

---

[🇷🇺 Русский](../../UPGRADING.md) · [🇬🇧 English](../en/UPGRADING.md) · [🇩🇪 Deutsch](../de/UPGRADING.md) · [🇫🇷 Français](../fr/UPGRADING.md) · [🇪🇸 Español](../es/UPGRADING.md) · **🇮🇹 Italiano**
