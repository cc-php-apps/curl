[🇷🇺 Русский](../ru/Features.md) · [🇬🇧 English](../en/Features.md) · [🇩🇪 Deutsch](../de/Features.md) · [🇫🇷 Français](../fr/Features.md) · [🇪🇸 Español](../es/Features.md) · **🇮🇹 Italiano**

# Funzionalità

Ogni funzionalità ha una pagina dedicata con un esempio e un diagramma mermaid
del ciclo di vita.

| Funzionalità | Pagina | In breve |
|---|---|---|
| API fluente della richiesta | [Fluent-API](Feature-Fluent-API.md) | builder immutabile della richiesta |
| Pool parallelo | [Pool](Feature-Pool.md) | `curl_multi` con finestra di concorrenza |
| Handle condiviso | [Share](Feature-Share.md) | cache condivisa di DNS/TLS/cookie |
| Cookie (RFC 6265) | [Cookie](Feature-Cookies.md) | analisi, memorizzazione, invio |
| Trasferimento in streaming | [Streaming](Feature-Streaming.md) | download/upload senza buffer, ripresa, avanzamento |
| Upload di file | [Upload di file](Feature-Uploads.md) | multipart, più file, MIME/nome, dalla memoria |
| Analisi della risposta | [Analisi della risposta](Feature-Parsing.md) | JSON/XML/YAML/NEON, rilevamento automatico del formato |
| Prestazioni | [Prestazioni](Feature-Performance.md) | keep-alive, cache DNS/TLS condivisa, risoluzione SSRF unica |
| Retry | [Retry](Feature-Retries.md) | backoff esponenziale + `Retry-After` |
| Redirect | [Redirect](Feature-Redirects.md) | hop manuali con nuova verifica SSRF |
| Protezione SSRF | [SSRF](Feature-Ssrf.md) | blocco delle reti private a ogni hop |
| Sicurezza | [Sicurezza](Feature-Security.md) | mascheramento dei segreti, mTLS, pinning, limite della risposta |
| Strumenti di test | [Test](Feature-Testing-tools.md) | mock handler, esportazione come comando `curl` |
| Client PSR-18 | [Psr18](Feature-Psr18.md) | adattatore PSR-18 sopra l'intera pipeline |
| Promise e asincronia | [Promises](Feature-Promises.md) | `sendAsync`, `then`, `all`/`settle`/`any` |
| URI di base, template RFC 6570 e IDN | [Uri](Feature-Uri.md) | base, template RFC 6570, punycode |
| Middleware, hook e cronologia | [Middleware](Feature-Middleware.md) | hook, cronologia, eccezioni 4xx/5xx |
| Logging PSR-3 | [Logging](Feature-Logging.md) | PSR-3 con mascheramento dei segreti |
| Cache HTTP (RFC 9111) | [Cache](Feature-Cache.md) | PSR-16, `Cache-Control`, `ETag`/`304` |
| Proxy e rotazione | [Proxy](Feature-Proxy.md) | HTTP/SOCKS5, `no_proxy`, rotazione con failover |
| Limitazione della frequenza delle richieste | [Rate-limit](Feature-Rate-limit.md) | finestra scorrevole, globale o per host |
| Autenticazione | [Auth](Feature-Auth.md) | Basic, Bearer, Digest, NTLM, WSSE |
| Impostazioni per pattern di URL | [Scoping](Feature-Scoping.md) | impostazioni per espressione regolare dell'URL |
| Server-Sent Events | [Sse](Feature-Sse.md) | flusso di eventi con riconnessione |
| HAR: esportazione e riproduzione | [Har](Feature-Har.md) | esportazione HAR 1.2 e riproduzione |
| Trasporto senza ext-curl | [Stream-transport](Feature-Stream-transport.md) | le stesse richieste senza l'estensione cURL |
| Download parallelo a segmenti | [Segmented-download](Feature-Segmented-download.md) | segmenti `Range` paralleli |
| HTTP/2 server push | [Server-push](Feature-Server-push.md) | ricezione dei push con protezione dell'origine |

## Confronto delle funzionalità con le alternative

Vedi la pagina dedicata [Confronto con le alternative](Comparison.md) — tabelle di
funzionalità, prestazioni, memoria, sicurezza e qualità del codice con la colonna
🏆 Vincitore per sette soluzioni popolari e l'ext-curl nativo.

---

[🇷🇺 Русский](../ru/Features.md) · [🇬🇧 English](../en/Features.md) · [🇩🇪 Deutsch](../de/Features.md) · [🇫🇷 Français](../fr/Features.md) · [🇪🇸 Español](../es/Features.md) · **🇮🇹 Italiano**
