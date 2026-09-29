[🇷🇺 Русский](../ru/Features.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Features.md) · [🇫🇷 Français](../fr/Features.md) · [🇪🇸 Español](../es/Features.md) · [🇮🇹 Italiano](../it/Features.md)

# Features

Every feature has its own page with an example and a mermaid lifecycle
diagram.

| Feature | Page | Summary |
|---|---|---|
| Fluent request API | [Fluent-API](Feature-Fluent-API.md) | immutable request builder |
| Concurrent pool | [Pool](Feature-Pool.md) | `curl_multi` with a concurrency window |
| Shared handle | [Share](Feature-Share.md) | shared DNS/TLS/cookie cache |
| Cookies (RFC 6265) | [Cookies](Feature-Cookies.md) | parsing, storage, sending |
| Streaming transfer | [Streaming](Feature-Streaming.md) | unbuffered download/upload, resume, progress |
| File uploads | [File uploads](Feature-Uploads.md) | multipart, multiple files, MIME type/file name, from memory |
| Response parsing | [Response parsing](Feature-Parsing.md) | JSON/XML/YAML/NEON, automatic format detection |
| Performance | [Performance](Feature-Performance.md) | keep-alive, shared DNS/TLS cache, single SSRF resolution |
| Retries | [Retries](Feature-Retries.md) | exponential backoff + `Retry-After` |
| Redirects | [Redirects](Feature-Redirects.md) | manual hops with an SSRF re-check |
| SSRF protection | [SSRF](Feature-Ssrf.md) | private networks blocked on every hop |
| Security | [Security](Feature-Security.md) | secret redaction, mTLS, pinning, response limit |
| Testing tools | [Testing](Feature-Testing-tools.md) | mock handler, export as a `curl` command |
| PSR-18 client | [Psr18](Feature-Psr18.md) | PSR-18 adapter on top of the whole pipeline |
| Promises and asynchrony | [Promises](Feature-Promises.md) | `sendAsync`, `then`, `all`/`settle`/`any` |
| Base URI, RFC 6570 templates and IDN | [Uri](Feature-Uri.md) | base, RFC 6570 templates, punycode |
| Middleware, hooks and history | [Middleware](Feature-Middleware.md) | hooks, history, 4xx/5xx exceptions |
| PSR-3 logging | [Logging](Feature-Logging.md) | PSR-3 with secret redaction |
| HTTP cache (RFC 9111) | [Cache](Feature-Cache.md) | PSR-16, `Cache-Control`, `ETag`/`304` |
| Proxy and rotation | [Proxy](Feature-Proxy.md) | HTTP/SOCKS5, `no_proxy`, rotation with failover |
| Request rate limiting | [Rate-limit](Feature-Rate-limit.md) | sliding window, global or per host |
| Authentication | [Auth](Feature-Auth.md) | Basic, Bearer, Digest, NTLM, WSSE |
| Per-URL-pattern options | [Scoping](Feature-Scoping.md) | options by URL regular expression |
| Server-Sent Events | [Sse](Feature-Sse.md) | event stream with reconnection |
| HAR: export and replay | [Har](Feature-Har.md) | HAR 1.2 export and replay |
| Transport without ext-curl | [Stream-transport](Feature-Stream-transport.md) | the same requests without the cURL extension |
| Segmented parallel download | [Segmented-download](Feature-Segmented-download.md) | parallel `Range` segments |
| HTTP/2 server push | [Server-push](Feature-Server-push.md) | accepting pushes with origin protection |

## Feature comparison with alternatives

See the dedicated page [Comparison with alternatives](Comparison.md) — tables of
features, performance, memory, security and code quality with a
🏆 Winner column for seven popular solutions and native ext-curl.

---

[🇷🇺 Русский](../ru/Features.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Features.md) · [🇫🇷 Français](../fr/Features.md) · [🇪🇸 Español](../es/Features.md) · [🇮🇹 Italiano](../it/Features.md)
