[🇷🇺 Русский](../ru/Features.md) · [🇬🇧 English](../en/Features.md) · [🇩🇪 Deutsch](../de/Features.md) · [🇫🇷 Français](../fr/Features.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Features.md)

# Características

Cada característica tiene su propia página con un ejemplo y un diagrama mermaid del
ciclo de vida.

| Característica | Página | En resumen |
|---|---|---|
| API fluida de peticiones | [Fluent-API](Feature-Fluent-API.md) | constructor inmutable de peticiones |
| Pool paralelo | [Pool](Feature-Pool.md) | `curl_multi` con ventana de concurrencia |
| Descriptor compartido | [Share](Feature-Share.md) | caché compartida de DNS/TLS/cookies |
| Cookies (RFC 6265) | [Cookies](Feature-Cookies.md) | análisis, almacenamiento, envío |
| Transferencia en streaming | [Streaming](Feature-Streaming.md) | descarga/subida sin búfer, reanudación, progreso |
| Subida de archivos | [Subida de archivos](Feature-Uploads.md) | multipart, varios archivos, MIME/nombre, desde memoria |
| Análisis de la respuesta | [Análisis de la respuesta](Feature-Parsing.md) | JSON/XML/YAML/NEON, detección automática del formato |
| Rendimiento | [Rendimiento](Feature-Performance.md) | keep-alive, caché compartida de DNS/TLS, resolución SSRF única |
| Reintentos | [Reintentos](Feature-Retries.md) | backoff exponencial + `Retry-After` |
| Redirecciones | [Redirecciones](Feature-Redirects.md) | saltos manuales con nueva verificación SSRF |
| Protección SSRF | [SSRF](Feature-Ssrf.md) | bloqueo de redes privadas en cada salto |
| Seguridad | [Seguridad](Feature-Security.md) | enmascaramiento de secretos, mTLS, pinning, límite de respuesta |
| Herramientas de pruebas | [Pruebas](Feature-Testing-tools.md) | manejador mock, exportación a comando `curl` |
| Cliente PSR-18 | [Psr18](Feature-Psr18.md) | adaptador PSR-18 sobre todo el pipeline |
| Promesas y asincronía | [Promises](Feature-Promises.md) | `sendAsync`, `then`, `all`/`settle`/`any` |
| URI base, plantillas RFC 6570 e IDN | [Uri](Feature-Uri.md) | base, plantillas RFC 6570, punycode |
| Middleware, hooks e historial | [Middleware](Feature-Middleware.md) | hooks, historial, excepciones 4xx/5xx |
| Logging PSR-3 | [Logging](Feature-Logging.md) | PSR-3 con enmascaramiento de secretos |
| Caché HTTP (RFC 9111) | [Cache](Feature-Cache.md) | PSR-16, `Cache-Control`, `ETag`/`304` |
| Proxy y rotación | [Proxy](Feature-Proxy.md) | HTTP/SOCKS5, `no_proxy`, rotación con failover |
| Limitación de la frecuencia de peticiones | [Rate-limit](Feature-Rate-limit.md) | ventana deslizante, global o por host |
| Autenticación | [Auth](Feature-Auth.md) | Basic, Bearer, Digest, NTLM, WSSE |
| Opciones por patrón de URL | [Scoping](Feature-Scoping.md) | opciones según una expresión regular de URL |
| Server-Sent Events | [Sse](Feature-Sse.md) | flujo de eventos con reconexión |
| HAR: exportación y reproducción | [Har](Feature-Har.md) | exportación HAR 1.2 y reproducción |
| Transporte sin ext-curl | [Stream-transport](Feature-Stream-transport.md) | las mismas peticiones sin la extensión cURL |
| Descarga paralela segmentada | [Segmented-download](Feature-Segmented-download.md) | segmentos `Range` en paralelo |
| HTTP/2 server push | [Server-push](Feature-Server-push.md) | recepción de push con protección del origen |

## Comparación de características con las alternativas

Consulte la página dedicada [Comparación con alternativas](Comparison.md): tablas de
funcionalidad, rendimiento, memoria, seguridad y calidad del código con la columna
🏆 Ganador para siete soluciones populares y el ext-curl nativo.

---

[🇷🇺 Русский](../ru/Features.md) · [🇬🇧 English](../en/Features.md) · [🇩🇪 Deutsch](../de/Features.md) · [🇫🇷 Français](../fr/Features.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Features.md)
