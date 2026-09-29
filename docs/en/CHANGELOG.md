[🇷🇺 Русский](../../CHANGELOG.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/CHANGELOG.md) · [🇫🇷 Français](../fr/CHANGELOG.md) · [🇪🇸 Español](../es/CHANGELOG.md) · [🇮🇹 Italiano](../it/CHANGELOG.md)

<p align="center">
  <img src="../../assets/banner.svg" alt="CloudCastle Curl" width="100%">
</p>

# Changelog

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [SemVer](https://semver.org/).

## [Unreleased]

## [1.3.0] - 2026-09-29

### Added

- PSR-18: `Psr18\Psr18Client` (with PSR-17 factory discovery) and the
  `Psr18\NetworkError`/`RequestError` exceptions.
- Asynchrony: `Promise` (`then`, `wait`, `all`, `settle`, `any`) and
  `Client::sendAsync()`.
- Event loop integration: `Pool::tick()` performs a non-blocking step and
  returns completed results, `Pool::isIdle()` reports completion.
- HTTP/2 server push: `Pool::acceptServerPush()` with a filter and origin
  verification; accepted resources are yielded as results keyed `push:<URL>`.
- Base URI (`Client::withBaseUri()`), RFC 6570 URI templates (`UriTemplate`,
  variables in `Client::request()`), IDN domains (`Idn`, punycode).
- Middleware: `LogMiddleware` (PSR-3), `HistoryMiddleware`, `HookMiddleware`,
  `CacheMiddleware` (RFC 9111 on top of PSR-16), `RateLimitMiddleware`,
  `ProxyRotationMiddleware`, `ScopingMiddleware` (per-URL-pattern options),
  `WsseAuthMiddleware`, `HttpErrorMiddleware` (`HttpStatusException` on 4xx/5xx).
- Server-Sent Events (`EventSource\EventSource`), HAR export and replay
  (`Har\HarExporter`, `Har\HarHandler`), a transport without `ext-curl`
  (`Stream\StreamHandler`), segmented parallel download (`SegmentedDownload`).
- Options: network interface binding, idle timeout, `Expect` control,
  verbose log, certificate chain, minimum TLS version, transfer speed
  limit, delay before sending, header inspection before the body is received and
  early abort.
- Automatic comparison tables against six alternatives (`composer docs:build`)
  and memory leak tests over a real network.

### Changed

- Streaming download to a file is written by cURL itself (`CURLOPT_FILE`) with a
  256 KiB receive buffer — without copying chunks into PHP strings: faster and with
  constant memory; the body size limit is checked against the progress counter.
- Classes needed only for errors and IDN domains (`Security\Redactor`, `Idn`)
  are no longer loaded on the successful path of ASCII requests.
- `Client::create()` now shares the connection cache between exchanges and pools
  by default (`ShareHandle(shareConnections: true)`): repeated batches of
  concurrent requests to the same hosts do not reopen connections.
- Response header parsing builds the set in a single pass (`Headers::fromGroups`)
  instead of copying the immutable set for every line.
- Building a pool exchange result has been moved to the internal `Handler\ExchangeOutcome`.

## [1.2.1] - 2026-09-03

### Changed

- Performance: the constant part of the cURL options (TLS, timeouts, protocol
  version, proxy) depends only on `RequestOptions` and does not change during the
  client's lifetime, so it is computed once and reused — only the variable part
  (address, method, headers, body) is rebuilt per request. Building the option
  set is roughly twice as fast.

## [1.2.0] - 2026-09-03

### Changed

- Performance: the cURL handle is reused between exchanges (connection keep-alive)
  together with `CURLOPT_TCP_KEEPALIVE` — repeated requests to the same host
  do not perform a new TCP/TLS handshake. Security options are set again
  on every exchange, so protection is not weakened.
- SSRF protection resolves the host name once and pins the verified IP address to the
  connection (`CURLOPT_RESOLVE`): the repeated DNS resolution on the cURL side is
  eliminated and the DNS spoofing window between the check and the connection (DNS rebinding) is closed.
- The standard client (`Client::create`) uses a shared DNS and
  TLS session cache (`ShareHandle`) by default.
- Internal CPU optimizations: the middleware pipeline is built once per client;
  the body sink mode of the response accumulator is computed in advance.

### Added

- `Uri::effectivePort()` — the effective request port (set explicitly or the
  scheme's default port: `443` for `https`, otherwise `80`).

## [1.1.0] - 2026-09-03

### Added

- File uploads via `UploadFile`: a file from disk (`fromPath`) or from memory
  (`fromString`), setting the part's MIME type and the file name sent.
- `Body::multipart()` and `PendingRequest::withMultipart()` accept a path,
  an `UploadFile` or a list of values; multiple files in one field
  are expanded into `name[0]`, `name[1]`, … Support for `CURLStringFile` in
  the body preview and `curl` command export.
- Response body parsing: `Response::xml()`, `Response::yaml()`, `Response::neon()`
  and `Response::parsed()` with automatic format detection by `Content-Type` and
  content. The `BodyFormat` enum and the `ResponseFormatException` exception
  (including when the header contradicts the content).
- `Response` implements `Stringable`: casting to string returns the response body.

### Changed

- `Response::json()` now uses `cloud-castle/parser-json` (behavior
  preserved, a unified format parsing stack).
- Added the `cloud-castle/parser-json`, `cloud-castle/parser-xml`,
  `cloud-castle/parser-yaml`, `cloud-castle/parser-neon` dependencies for parsing the response
  body; the network layer still requires only `ext-curl`.

## [1.0.0] - 2026-09-02

### Added

- The fluent request builder `PendingRequest` and the `Client` with the standard
  middleware pipeline (retries → redirects → SSRF protection).
- The static facade `Curl` for one-off requests.
- The concurrent `Pool` on `curl_multi` with a concurrency window and independent
  `PoolResult` results.
- The shared `ShareHandle` pool (`curl_share`): DNS, TLS sessions, cookies, connections.
- Cookies (RFC 6265): `Cookie`, `CookieJar` (persisting to a file), `CookieMiddleware`.
- The request body `Body`: raw, JSON, form, multipart with files, streaming
  file upload.
- Streaming response download to a file or a chunk handler, resume (`Range`),
  progress callback.
- `RetryMiddleware` retries with `Backoff` (exponential backoff + jitter),
  `Retry-After` support, retries on status codes and network failures/timeouts.
- `RedirectMiddleware` redirects: 301/302/303 → GET, credentials stripped
  on host change, SSRF re-check on every hop.
- Security: SSRF protection (`SsrfGuard`), secret redaction (`Redactor`),
  secure TLS by default, mTLS and certificate pinning (`Tls`), response size
  limit.
- Diagnostics: timings (`Timing`), exporting a request as a `curl` command
  (`CurlCommandExporter`), a mock handler (`MockHandler`).
- Proxy (`Proxy`): HTTP/SOCKS5, authentication, tunneling.
- Full quality stack: PHPStan max, Psalm errorLevel 1, PHPMD, Deptrac, Rector,
  PHP CS Fixer, PHPCS; 100% line coverage, 100% MSI.

## [0.1.0] - 2026-07-23

### Added

- Initial package skeleton: directory structure, quality stack, GitVerse CI/CD.

---

[🇷🇺 Русский](../../CHANGELOG.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/CHANGELOG.md) · [🇫🇷 Français](../fr/CHANGELOG.md) · [🇪🇸 Español](../es/CHANGELOG.md) · [🇮🇹 Italiano](../it/CHANGELOG.md)
