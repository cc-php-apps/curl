[🇷🇺 Русский](../ru/Features.md) · [🇬🇧 English](../en/Features.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Features.md) · [🇪🇸 Español](../es/Features.md) · [🇮🇹 Italiano](../it/Features.md)

# Funktionen

Jede Funktion hat eine eigene Seite mit Beispiel und Mermaid-Diagramm des
Lebenszyklus.

| Funktion | Seite | Kurz |
|---|---|---|
| Fluent Request API | [Fluent-API](Feature-Fluent-API.md) | unveränderlicher Request Builder |
| Paralleler Pool | [Pool](Feature-Pool.md) | `curl_multi` mit Nebenläufigkeitsfenster |
| Gemeinsames Handle | [Share](Feature-Share.md) | gemeinsamer DNS/TLS/Cookie-Cache |
| Cookies (RFC 6265) | [Cookies](Feature-Cookies.md) | Parsen, Speichern, Senden |
| Streaming-Übertragung | [Streaming](Feature-Streaming.md) | Download/Upload ohne Puffer, Fortsetzung, Fortschritt |
| Datei-Upload | [Datei-Upload](Feature-Uploads.md) | multipart, mehrere Dateien, MIME/Name, aus dem Speicher |
| Parsen der Antwort | [Parsen der Antwort](Feature-Parsing.md) | JSON/XML/YAML/NEON, automatische Formaterkennung |
| Leistung | [Leistung](Feature-Performance.md) | Keep-alive, gemeinsamer DNS/TLS-Cache, einmalige SSRF-Auflösung |
| Wiederholungen | [Wiederholungen](Feature-Retries.md) | exponentieller Backoff + `Retry-After` |
| Weiterleitungen | [Weiterleitungen](Feature-Redirects.md) | manuelle Hops mit erneuter SSRF-Prüfung |
| SSRF-Schutz | [SSRF](Feature-Ssrf.md) | Blockieren privater Netze bei jedem Hop |
| Sicherheit | [Sicherheit](Feature-Security.md) | Maskierung von Geheimnissen, mTLS, Pinning, Antwortlimit |
| Testwerkzeuge | [Tests](Feature-Testing-tools.md) | Mock-Handler, Export als `curl`-Befehl |
| PSR-18-Client | [Psr18](Feature-Psr18.md) | PSR-18-Adapter über der gesamten Pipeline |
| Promises und Asynchronität | [Promises](Feature-Promises.md) | `sendAsync`, `then`, `all`/`settle`/`any` |
| Basis-URI, RFC-6570-Templates und IDN | [Uri](Feature-Uri.md) | Basis, RFC-6570-Templates, Punycode |
| Middleware, Hooks und Verlauf | [Middleware](Feature-Middleware.md) | Hooks, Verlauf, Exceptions bei 4xx/5xx |
| PSR-3-Logging | [Logging](Feature-Logging.md) | PSR-3 mit Maskierung von Geheimnissen |
| HTTP-Cache (RFC 9111) | [Cache](Feature-Cache.md) | PSR-16, `Cache-Control`, `ETag`/`304` |
| Proxy und Rotation | [Proxy](Feature-Proxy.md) | HTTP/SOCKS5, `no_proxy`, Rotation mit Failover |
| Begrenzung der Anfragerate | [Rate-limit](Feature-Rate-limit.md) | gleitendes Fenster, global oder pro Host |
| Authentifizierung | [Auth](Feature-Auth.md) | Basic, Bearer, Digest, NTLM, WSSE |
| Einstellungen per URL-Muster | [Scoping](Feature-Scoping.md) | Einstellungen per regulärem Ausdruck auf die URL |
| Server-Sent Events | [Sse](Feature-Sse.md) | Ereignisstrom mit Wiederverbindung |
| HAR: Export und Wiedergabe | [Har](Feature-Har.md) | Export von HAR 1.2 und Wiedergabe |
| Transport ohne ext-curl | [Stream-transport](Feature-Stream-transport.md) | dieselben Anfragen ohne cURL-Erweiterung |
| Segmentierter paralleler Download | [Segmented-download](Feature-Segmented-download.md) | parallele `Range`-Segmente |
| HTTP/2 Server Push | [Server-push](Feature-Server-push.md) | Push-Empfang mit Prüfung der Herkunft |

## Vergleich der Funktionen mit Alternativen

Siehe die eigene Seite [Vergleich mit Alternativen](Comparison.md) — Tabellen zu
Funktionsumfang, Leistung, Speicher, Sicherheit und Codequalität mit der Spalte
🏆 Sieger für sieben verbreitete Lösungen und das native ext-curl.

---

[🇷🇺 Русский](../ru/Features.md) · [🇬🇧 English](../en/Features.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Features.md) · [🇪🇸 Español](../es/Features.md) · [🇮🇹 Italiano](../it/Features.md)
