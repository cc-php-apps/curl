[🇷🇺 Русский](../../CHANGELOG.md) · [🇬🇧 English](../en/CHANGELOG.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/CHANGELOG.md) · [🇪🇸 Español](../es/CHANGELOG.md) · [🇮🇹 Italiano](../it/CHANGELOG.md)

<p align="center">
  <img src="../../assets/banner.svg" alt="CloudCastle Curl" width="100%">
</p>

# Änderungsprotokoll

Format — [Keep a Changelog](https://keepachangelog.com/de/1.1.0/),
Versionierung — [SemVer](https://semver.org/lang/de/).

## [Unreleased]

## [1.3.0] - 2026-09-29

### Hinzugefügt

- PSR-18: `Psr18\Psr18Client` (mit automatischer Suche nach PSR-17-Factories)
  und die Exceptions `Psr18\NetworkError`/`RequestError`.
- Asynchronität: `Promise` (`then`, `wait`, `all`, `settle`, `any`) und
  `Client::sendAsync()`.
- Einbindung in Event Loops: `Pool::tick()` führt einen nicht blockierenden
  Schritt aus und gibt fertige Ergebnisse zurück, `Pool::isIdle()` meldet den
  Abschluss.
- HTTP/2 Server Push: `Pool::acceptServerPush()` mit Filter und Prüfung der
  Herkunft; angenommene Ressourcen werden als Ergebnisse mit dem Schlüssel
  `push:<URL>` ausgegeben.
- Basis-URI (`Client::withBaseUri()`), URI-Templates nach RFC 6570
  (`UriTemplate`, Variablen in `Client::request()`), IDN-Domains (`Idn`,
  Punycode).
- Middleware: `LogMiddleware` (PSR-3), `HistoryMiddleware`, `HookMiddleware`,
  `CacheMiddleware` (RFC 9111 auf Basis von PSR-16), `RateLimitMiddleware`,
  `ProxyRotationMiddleware`, `ScopingMiddleware` (Einstellungen per URL-Muster),
  `WsseAuthMiddleware`, `HttpErrorMiddleware` (`HttpStatusException` bei 4xx/5xx).
- Server-Sent Events (`EventSource\EventSource`), Export und Wiedergabe von HAR
  (`Har\HarExporter`, `Har\HarHandler`), Transport ohne `ext-curl`
  (`Stream\StreamHandler`), segmentierter paralleler Download
  (`SegmentedDownload`).
- Optionen: Bindung an eine Netzwerkschnittstelle, Leerlauf-Timeout, Steuerung
  von `Expect`, Verbose-Protokoll, Zertifikatskette, minimale TLS-Version,
  Geschwindigkeitsbegrenzung, Verzögerung vor dem Senden, Prüfung der Header vor
  dem Empfang des Bodys und vorzeitiger Abbruch.
- Automatische Vergleichstabellen mit sechs Alternativen (`composer docs:build`)
  und Tests auf Speicherlecks über ein echtes Netzwerk.

### Geändert

- Der Streaming-Download in eine Datei wird von cURL selbst geschrieben
  (`CURLOPT_FILE`) mit einem Empfangspuffer von 256 KiB — ohne Kopieren der
  Fragmente in PHP-Strings: schneller und mit konstantem Speicherverbrauch; das
  Größenlimit des Bodys wird anhand des Fortschrittszählers geprüft.
- Klassen, die nur für Fehler und IDN-Domains benötigt werden
  (`Security\Redactor`, `Idn`), werden auf dem Erfolgspfad von ASCII-Anfragen
  nicht mehr geladen.
- `Client::create()` teilt standardmäßig den Verbindungscache zwischen
  Übertragungen und Pools (`ShareHandle(shareConnections: true)`): Wiederholte
  Stapel paralleler Anfragen an dieselben Hosts öffnen die Verbindungen nicht
  erneut.
- Das Parsen der Antwort-Header baut die Sammlung in einem Durchlauf auf
  (`Headers::fromGroups`), statt die unveränderliche Sammlung für jede Zeile zu
  kopieren.
- Das Zusammenstellen des Übertragungsergebnisses im Pool wurde in das interne
  `Handler\ExchangeOutcome` ausgelagert.

## [1.2.1] - 2026-09-03

### Geändert

- Leistung: Der konstante Teil der cURL-Optionen (TLS, Timeouts,
  Protokollversion, Proxy) hängt nur von `RequestOptions` ab und ändert sich
  während der Lebensdauer des Clients nicht; daher wird er einmal berechnet und
  wiederverwendet — pro Anfrage wird nur der variable Teil (Adresse, Methode,
  Header, Body) neu aufgebaut. Das Zusammenstellen der Optionen ist etwa doppelt
  so schnell.

## [1.2.0] - 2026-09-03

### Geändert

- Leistung: Das cURL-Handle wird zwischen Übertragungen wiederverwendet
  (Keep-alive der Verbindungen) zusammen mit `CURLOPT_TCP_KEEPALIVE` —
  wiederholte Anfragen an denselben Host führen keinen neuen TCP/TLS-Handshake
  durch. Die Sicherheitsoptionen werden bei jeder Übertragung neu gesetzt,
  daher wird der Schutz nicht geschwächt.
- Der SSRF-Schutz löst den Namen einmal auf und fixiert die geprüfte IP-Adresse
  in der Verbindung (`CURLOPT_RESOLVE`): Die erneute DNS-Auflösung auf Seiten
  von cURL entfällt, und das Fenster für DNS-Manipulation zwischen Prüfung und
  Verbindungsaufbau (DNS-Rebinding) ist geschlossen.
- Der Standard-Client (`Client::create`) verwendet standardmäßig einen
  gemeinsamen Cache für DNS und TLS-Sitzungen (`ShareHandle`).
- Interne CPU-Optimierungen: Die Middleware-Pipeline wird einmal pro Client
  aufgebaut; der Modus des Body-Empfängers im Antwortsammler wird im Voraus
  berechnet.

### Hinzugefügt

- `Uri::effectivePort()` — effektiver Port der Anfrage (explizit angegeben oder
  Standardport des Schemas: `443` für `https`, sonst `80`).

## [1.1.0] - 2026-09-03

### Hinzugefügt

- Datei-Upload über `UploadFile`: Datei von der Festplatte (`fromPath`) oder aus
  dem Speicher (`fromString`), Angabe des MIME-Typs des Teils und des
  gesendeten Dateinamens.
- `Body::multipart()` und `PendingRequest::withMultipart()` akzeptieren einen
  Pfad, `UploadFile` oder eine Liste von Werten; mehrere Dateien in einem Feld
  werden zu `name[0]`, `name[1]`, … aufgefächert. Unterstützung von
  `CURLStringFile` in der Body-Vorschau und im Export als `curl`-Befehl.
- Parsen des Antwort-Bodys: `Response::xml()`, `Response::yaml()`,
  `Response::neon()` und `Response::parsed()` mit automatischer Formaterkennung
  anhand von `Content-Type` und Inhalt. Die Aufzählung `BodyFormat` und die
  Exception `ResponseFormatException` (auch bei Widerspruch zwischen Header und
  Inhalt).
- `Response` implementiert `Stringable`: Die Umwandlung in einen String liefert
  den Antwort-Body.

### Geändert

- `Response::json()` wurde auf `cloud-castle/parser-json` umgestellt (Verhalten
  beibehalten, einheitlicher Stack für das Parsen von Formaten).
- Die Abhängigkeiten `cloud-castle/parser-json`, `cloud-castle/parser-xml`,
  `cloud-castle/parser-yaml`, `cloud-castle/parser-neon` wurden zum Parsen des
  Antwort-Bodys hinzugefügt; die Netzwerkschicht benötigt weiterhin nur
  `ext-curl`.

## [1.0.0] - 2026-09-02

### Hinzugefügt

- Fluent Request Builder `PendingRequest` und Client `Client` mit
  Standard-Middleware-Pipeline (Wiederholungen → Weiterleitungen → SSRF-Schutz).
- Statische Fassade `Curl` für einmalige Anfragen.
- Paralleler Pool `Pool` auf Basis von `curl_multi` mit Nebenläufigkeitsfenster
  und unabhängigen Ergebnissen `PoolResult`.
- Gemeinsamer Pool `ShareHandle` (`curl_share`): DNS, TLS-Sitzungen, Cookies,
  Verbindungen.
- Cookies (RFC 6265): `Cookie`, `CookieJar` (Speichern in einer Datei),
  `CookieMiddleware`.
- Anfrage-Body `Body`: raw, JSON, Formular, multipart mit Dateien,
  Streaming-Upload einer Datei.
- Streaming-Download der Antwort in eine Datei oder einen Chunk-Handler,
  Fortsetzung (`Range`), Fortschritts-Callback.
- Wiederholungen `RetryMiddleware` mit `Backoff` (exponentieller Backoff +
  Jitter), Berücksichtigung von `Retry-After`, Wiederholung bei Statuscodes und
  Netzwerkfehlern/Timeouts.
- Weiterleitungen `RedirectMiddleware`: 301/302/303 → GET, Entfernen von
  Zugangsdaten beim Hostwechsel, erneute SSRF-Prüfung bei jedem Hop.
- Sicherheit: SSRF-Schutz (`SsrfGuard`), Maskierung von Geheimnissen
  (`Redactor`), sicheres TLS ab Werk, mTLS und Zertifikats-Pinning (`Tls`),
  Größenlimit der Antwort.
- Diagnose: Timings (`Timing`), Export der Anfrage als `curl`-Befehl
  (`CurlCommandExporter`), Mock-Handler (`MockHandler`).
- Proxy (`Proxy`): HTTP/SOCKS5, Authentifizierung, Tunneling.
- Vollständiger Qualitäts-Stack: PHPStan max, Psalm errorLevel 1, PHPMD,
  Deptrac, Rector, PHP CS Fixer, PHPCS; 100 % Zeilenabdeckung, MSI 100 %.

## [0.1.0] - 2026-07-23

### Hinzugefügt

- Erstes Grundgerüst des Pakets: Verzeichnisstruktur, Qualitäts-Stack, CI/CD
  auf GitVerse.

---

[🇷🇺 Русский](../../CHANGELOG.md) · [🇬🇧 English](../en/CHANGELOG.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/CHANGELOG.md) · [🇪🇸 Español](../es/CHANGELOG.md) · [🇮🇹 Italiano](../it/CHANGELOG.md)
