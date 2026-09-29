[🇷🇺 Русский](../../CHANGELOG.md) · [🇬🇧 English](../en/CHANGELOG.md) · [🇩🇪 Deutsch](../de/CHANGELOG.md) · [🇫🇷 Français](../fr/CHANGELOG.md) · [🇪🇸 Español](../es/CHANGELOG.md) · **🇮🇹 Italiano**

<p align="center">
  <img src="../../assets/banner.svg" alt="CloudCastle Curl" width="100%">
</p>

# Registro delle modifiche

Formato — [Keep a Changelog](https://keepachangelog.com/it-IT/1.1.0/),
versionamento — [SemVer](https://semver.org/lang/it/).

## [Unreleased]

## [1.3.0] - 2026-09-29

### Aggiunto

- PSR-18: `Psr18\Psr18Client` (con individuazione automatica delle factory PSR-17) ed eccezioni
  `Psr18\NetworkError`/`RequestError`.
- Asincronia: `Promise` (`then`, `wait`, `all`, `settle`, `any`) e
  `Client::sendAsync()`.
- Integrazione negli event loop: `Pool::tick()` esegue un passo non bloccante e
  restituisce i risultati pronti, `Pool::isIdle()` segnala il completamento.
- HTTP/2 server push: `Pool::acceptServerPush()` con filtro e verifica
  dell'origine; le risorse accettate vengono restituite come risultati con chiave `push:<URL>`.
- URI di base (`Client::withBaseUri()`), template URI RFC 6570 (`UriTemplate`,
  variabili in `Client::request()`), domini IDN (`Idn`, punycode).
- Middleware: `LogMiddleware` (PSR-3), `HistoryMiddleware`, `HookMiddleware`,
  `CacheMiddleware` (RFC 9111 sopra PSR-16), `RateLimitMiddleware`,
  `ProxyRotationMiddleware`, `ScopingMiddleware` (impostazioni per pattern di URL),
  `WsseAuthMiddleware`, `HttpErrorMiddleware` (`HttpStatusException` su 4xx/5xx).
- Server-Sent Events (`EventSource\EventSource`), esportazione e riproduzione HAR
  (`Har\HarExporter`, `Har\HarHandler`), trasporto senza `ext-curl`
  (`Stream\StreamHandler`), download parallelo a segmenti (`SegmentedDownload`).
- Opzioni: binding a un'interfaccia, timeout di inattività, controllo di `Expect`,
  log verbose, catena dei certificati, versione minima di TLS, limitazione
  della velocità, ritardo prima dell'invio, verifica degli header prima di ricevere il corpo e
  interruzione anticipata.
- Tabelle di confronto automatiche con sei alternative (`composer docs:build`)
  e test delle perdite di memoria su rete reale.

### Modificato

- Il download in streaming su file viene scritto direttamente da cURL (`CURLOPT_FILE`) con un buffer
  di ricezione di 256 KiB — senza copiare i frammenti in stringhe PHP: più veloce e con
  memoria costante; il limite di dimensione del corpo viene verificato tramite il contatore di avanzamento.
- Le classi necessarie solo per gli errori e i domini IDN (`Security\Redactor`, `Idn`)
  non vengono più caricate nel percorso di successo delle richieste ASCII.
- `Client::create()` per impostazione predefinita condivide tra scambi e pool la cache
  delle connessioni (`ShareHandle(shareConnections: true)`): i lotti ripetuti di
  richieste parallele verso gli stessi host non riaprono le connessioni.
- L'analisi degli header della risposta costruisce l'insieme in un solo passaggio (`Headers::fromGroups`)
  invece di copiare l'insieme immutabile a ogni riga.
- La costruzione del risultato di uno scambio del pool è stata spostata nella classe interna `Handler\ExchangeOutcome`.

## [1.2.1] - 2026-09-03

### Modificato

- Prestazioni: la parte costante delle opzioni cURL (TLS, timeout, versione
  del protocollo, proxy) dipende solo da `RequestOptions` e non cambia durante la vita
  del client, quindi viene calcolata una sola volta e riutilizzata — per
  ogni richiesta si ricostruisce solo la parte variabile (indirizzo, metodo, header,
  corpo). La costruzione dell'insieme di opzioni è circa due volte più veloce.

## [1.2.0] - 2026-09-03

### Modificato

- Prestazioni: l'handle cURL viene riutilizzato tra gli scambi (keep-alive
  delle connessioni) insieme a `CURLOPT_TCP_KEEPALIVE` — le richieste ripetute verso lo stesso host
  non eseguono un nuovo handshake TCP/TLS. Le opzioni di sicurezza vengono reimpostate
  a ogni scambio, quindi la protezione non si indebolisce.
- La protezione SSRF risolve il nome una sola volta e fissa l'indirizzo IP verificato nella
  connessione (`CURLOPT_RESOLVE`): eliminata la risoluzione DNS ripetuta da parte di cURL e
  chiusa la finestra di sostituzione DNS tra verifica e connessione (DNS rebinding).
- Il client standard (`Client::create`) usa per impostazione predefinita una cache condivisa di DNS e
  sessioni TLS (`ShareHandle`).
- Ottimizzazioni interne della CPU: la pipeline dei middleware viene costruita una sola volta per client;
  la modalità del ricevitore del corpo nell'accumulatore della risposta viene calcolata in anticipo.

### Aggiunto

- `Uri::effectivePort()` — porta effettiva della richiesta (specificata esplicitamente oppure la porta predefinita
  dello schema: `443` per `https`, altrimenti `80`).

## [1.1.0] - 2026-09-03

### Aggiunto

- Upload di file tramite `UploadFile`: file dal disco (`fromPath`) o dalla memoria
  (`fromString`), impostazione del tipo MIME della parte e del nome del file inviato.
- `Body::multipart()` e `PendingRequest::withMultipart()` accettano un percorso,
  un `UploadFile` o un elenco di valori; più file in un solo campo
  vengono espansi in `nome[0]`, `nome[1]`, … Supporto di `CURLStringFile` nell'anteprima
  del corpo e nell'esportazione come comando `curl`.
- Analisi del corpo della risposta: `Response::xml()`, `Response::yaml()`, `Response::neon()`
  e `Response::parsed()` con rilevamento automatico del formato in base a `Content-Type` e
  al contenuto. Enumerazione `BodyFormat` ed eccezione `ResponseFormatException`
  (anche in caso di contraddizione tra header e contenuto).
- `Response` implementa `Stringable`: la conversione a stringa restituisce il corpo della risposta.

### Modificato

- `Response::json()` è stato portato su `cloud-castle/parser-json` (comportamento
  invariato, stack unico di analisi dei formati).
- Aggiunte le dipendenze `cloud-castle/parser-json`, `cloud-castle/parser-xml`,
  `cloud-castle/parser-yaml`, `cloud-castle/parser-neon` per l'analisi del corpo della
  risposta; il livello di rete continua a richiedere solo `ext-curl`.

## [1.0.0] - 2026-09-02

### Aggiunto

- Builder fluente della richiesta `PendingRequest` e client `Client` con la pipeline
  di middleware standard (retry → redirect → protezione SSRF).
- Facade statica `Curl` per richieste singole.
- Pool parallelo `Pool` basato su `curl_multi` con finestra di concorrenza e risultati
  indipendenti `PoolResult`.
- Pool condiviso `ShareHandle` (`curl_share`): DNS, sessioni TLS, cookie, connessioni.
- Cookie (RFC 6265): `Cookie`, `CookieJar` (salvataggio su file), `CookieMiddleware`.
- Corpo della richiesta `Body`: raw, JSON, form, multipart con file, upload
  di file in streaming.
- Download in streaming della risposta su file o in un callback dei chunk, ripresa (`Range`),
  callback di avanzamento.
- Retry `RetryMiddleware` con `Backoff` (backoff esponenziale + jitter),
  supporto di `Retry-After`, ripetizione per codici e per errori di rete/timeout.
- Redirect `RedirectMiddleware`: 301/302/303 → GET, rimozione delle credenziali
  al cambio di host, nuova verifica SSRF a ogni hop.
- Sicurezza: protezione SSRF (`SsrfGuard`), mascheramento dei segreti (`Redactor`),
  TLS sicuro per impostazione predefinita, mTLS e pinning del certificato (`Tls`), limite di dimensione della
  risposta.
- Diagnostica: tempi (`Timing`), esportazione della richiesta come comando `curl`
  (`CurlCommandExporter`), mock handler (`MockHandler`).
- Proxy (`Proxy`): HTTP/SOCKS5, autenticazione, tunneling.
- Stack di qualità completo: PHPStan max, Psalm errorLevel 1, PHPMD, Deptrac, Rector,
  PHP CS Fixer, PHPCS; copertura delle righe al 100%, MSI 100%.

## [0.1.0] - 2026-07-23

### Aggiunto

- Scheletro iniziale del pacchetto: struttura delle directory, stack di qualità, CI/CD GitVerse.

---

[🇷🇺 Русский](../../CHANGELOG.md) · [🇬🇧 English](../en/CHANGELOG.md) · [🇩🇪 Deutsch](../de/CHANGELOG.md) · [🇫🇷 Français](../fr/CHANGELOG.md) · [🇪🇸 Español](../es/CHANGELOG.md) · **🇮🇹 Italiano**
