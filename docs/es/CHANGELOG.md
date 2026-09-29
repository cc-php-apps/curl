[🇷🇺 Русский](../../CHANGELOG.md) · [🇬🇧 English](../en/CHANGELOG.md) · [🇩🇪 Deutsch](../de/CHANGELOG.md) · [🇫🇷 Français](../fr/CHANGELOG.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/CHANGELOG.md)

<p align="center">
  <img src="../../assets/banner.svg" alt="CloudCastle Curl" width="100%">
</p>

# Registro de cambios

Formato: [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/),
versionado: [SemVer](https://semver.org/lang/es/).

## [Unreleased]

## [1.3.0] - 2026-09-29

### Añadido

- PSR-18: `Psr18\Psr18Client` (con detección automática de fábricas PSR-17) y las
  excepciones `Psr18\NetworkError`/`RequestError`.
- Asincronía: `Promise` (`then`, `wait`, `all`, `settle`, `any`) y
  `Client::sendAsync()`.
- Integración con event loops: `Pool::tick()` ejecuta un paso no bloqueante y
  devuelve los resultados listos, `Pool::isIdle()` indica la finalización.
- HTTP/2 server push: `Pool::acceptServerPush()` con filtro y verificación del
  origen; los recursos aceptados se entregan como resultados con la clave `push:<URL>`.
- URI base (`Client::withBaseUri()`), plantillas de URI RFC 6570 (`UriTemplate`,
  variables en `Client::request()`), dominios IDN (`Idn`, punycode).
- Middleware: `LogMiddleware` (PSR-3), `HistoryMiddleware`, `HookMiddleware`,
  `CacheMiddleware` (RFC 9111 sobre PSR-16), `RateLimitMiddleware`,
  `ProxyRotationMiddleware`, `ScopingMiddleware` (opciones por patrón de URL),
  `WsseAuthMiddleware`, `HttpErrorMiddleware` (`HttpStatusException` en 4xx/5xx).
- Server-Sent Events (`EventSource\EventSource`), exportación y reproducción HAR
  (`Har\HarExporter`, `Har\HarHandler`), transporte sin `ext-curl`
  (`Stream\StreamHandler`), descarga paralela segmentada (`SegmentedDownload`).
- Opciones: vinculación a una interfaz, tiempo de espera por inactividad, control de
  `Expect`, registro verbose, cadena de certificados, versión mínima de TLS,
  limitación de velocidad, retardo antes del envío, inspección de cabeceras antes de
  recibir el cuerpo e interrupción anticipada.
- Tablas de comparación automáticas con seis alternativas (`composer docs:build`)
  y pruebas de fugas de memoria sobre una red real.

### Cambiado

- La descarga en streaming a un archivo la escribe el propio cURL (`CURLOPT_FILE`)
  con un búfer de recepción de 256 KiB, sin copiar fragmentos a cadenas de PHP: más
  rápida y con memoria constante; el límite de tamaño del cuerpo se comprueba
  mediante el contador de progreso.
- Las clases necesarias solo para errores y dominios IDN (`Security\Redactor`, `Idn`)
  ya no se cargan en la ruta de éxito de las peticiones ASCII.
- `Client::create()` comparte por defecto la caché de conexiones entre intercambios y
  pools (`ShareHandle(shareConnections: true)`): los lotes repetidos de peticiones
  paralelas a los mismos hosts no vuelven a abrir conexiones.
- El análisis de las cabeceras de la respuesta construye el conjunto en una sola
  pasada (`Headers::fromGroups`) en lugar de copiar un conjunto inmutable por cada línea.
- La construcción del resultado de un intercambio del pool se ha trasladado a la
  clase interna `Handler\ExchangeOutcome`.

## [1.2.1] - 2026-09-03

### Cambiado

- Rendimiento: la parte constante de las opciones de cURL (TLS, tiempos de espera,
  versión del protocolo, proxy) depende solo de `RequestOptions` y no cambia durante
  la vida del cliente, por lo que se calcula una sola vez y se reutiliza; en cada
  petición solo se reconstruye la parte variable (dirección, método, cabeceras,
  cuerpo). La construcción del conjunto de opciones es aproximadamente el doble de rápida.

## [1.2.0] - 2026-09-03

### Cambiado

- Rendimiento: el descriptor de cURL se reutiliza entre intercambios (keep-alive de
  conexiones) junto con `CURLOPT_TCP_KEEPALIVE`: las peticiones repetidas al mismo host
  no realizan un nuevo handshake TCP/TLS. Las opciones de seguridad se establecen de
  nuevo en cada intercambio, por lo que la protección no se debilita.
- La protección SSRF resuelve el nombre una sola vez y fija la dirección IP verificada
  en la conexión (`CURLOPT_RESOLVE`): se elimina la resolución DNS repetida por parte de
  cURL y se cierra la ventana de suplantación DNS entre la verificación y la conexión
  (DNS rebinding).
- El cliente estándar (`Client::create`) usa por defecto la caché compartida de DNS y
  de sesiones TLS (`ShareHandle`).
- Optimizaciones internas de CPU: el pipeline de middleware se construye una vez por
  cliente; el modo del receptor del cuerpo en el acumulador de la respuesta se calcula
  de antemano.

### Añadido

- `Uri::effectivePort()`: puerto efectivo de la petición (el indicado explícitamente
  o el puerto por defecto del esquema: `443` para `https`, en otro caso `80`).

## [1.1.0] - 2026-09-03

### Añadido

- Subida de archivos mediante `UploadFile`: archivo desde disco (`fromPath`) o desde
  memoria (`fromString`), con indicación del tipo MIME de la parte y del nombre de
  archivo enviado.
- `Body::multipart()` y `PendingRequest::withMultipart()` aceptan una ruta,
  `UploadFile` o una lista de valores; varios archivos en un mismo campo se expanden
  a `nombre[0]`, `nombre[1]`, … Compatibilidad con `CURLStringFile` en la vista previa
  del cuerpo y en la exportación a comando `curl`.
- Análisis del cuerpo de la respuesta: `Response::xml()`, `Response::yaml()`,
  `Response::neon()` y `Response::parsed()` con detección automática del formato a
  partir de `Content-Type` y del contenido. Enumeración `BodyFormat` y excepción
  `ResponseFormatException` (también en caso de contradicción entre la cabecera y el
  contenido).
- `Response` implementa `Stringable`: la conversión a cadena devuelve el cuerpo de la
  respuesta.

### Cambiado

- `Response::json()` pasa a usar `cloud-castle/parser-json` (comportamiento
  conservado, pila única de análisis de formatos).
- Se añaden las dependencias `cloud-castle/parser-json`, `cloud-castle/parser-xml`,
  `cloud-castle/parser-yaml`, `cloud-castle/parser-neon` para analizar el cuerpo de la
  respuesta; la capa de red sigue requiriendo solo `ext-curl`.

## [1.0.0] - 2026-09-02

### Añadido

- Constructor fluido de peticiones `PendingRequest` y cliente `Client` con el pipeline
  de middleware estándar (reintentos → redirecciones → protección SSRF).
- Fachada estática `Curl` para peticiones puntuales.
- Pool paralelo `Pool` sobre `curl_multi` con ventana de concurrencia y resultados
  independientes `PoolResult`.
- Pool compartido `ShareHandle` (`curl_share`): DNS, sesiones TLS, cookies, conexiones.
- Cookies (RFC 6265): `Cookie`, `CookieJar` (guardado en archivo), `CookieMiddleware`.
- Cuerpo de la petición `Body`: raw, JSON, formulario, multipart con archivos, subida
  de archivo en streaming.
- Descarga en streaming de la respuesta a un archivo o a un manejador de fragmentos,
  reanudación (`Range`), callback de progreso.
- Reintentos `RetryMiddleware` con `Backoff` (backoff exponencial + jitter), respeto de
  `Retry-After`, repetición por códigos y por fallos de red/tiempos de espera.
- Redirecciones `RedirectMiddleware`: 301/302/303 → GET, eliminación de credenciales al
  cambiar de host, nueva verificación SSRF en cada salto.
- Seguridad: protección SSRF (`SsrfGuard`), enmascaramiento de secretos (`Redactor`),
  TLS seguro por defecto, mTLS y pinning de certificado (`Tls`), límite de tamaño de
  la respuesta.
- Diagnóstico: tiempos (`Timing`), exportación de la petición a comando `curl`
  (`CurlCommandExporter`), manejador mock (`MockHandler`).
- Proxy (`Proxy`): HTTP/SOCKS5, autenticación, tunelización.
- Pila de calidad completa: PHPStan max, Psalm errorLevel 1, PHPMD, Deptrac, Rector,
  PHP CS Fixer, PHPCS; cobertura de líneas del 100 %, MSI del 100 %.

## [0.1.0] - 2026-07-23

### Añadido

- Esqueleto inicial del paquete: estructura de directorios, pila de calidad, CI/CD en GitVerse.

---

[🇷🇺 Русский](../../CHANGELOG.md) · [🇬🇧 English](../en/CHANGELOG.md) · [🇩🇪 Deutsch](../de/CHANGELOG.md) · [🇫🇷 Français](../fr/CHANGELOG.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/CHANGELOG.md)
