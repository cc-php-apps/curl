[🇷🇺 Русский](../ru/Feature-Performance.md) · [🇬🇧 English](../en/Feature-Performance.md) · [🇩🇪 Deutsch](../de/Feature-Performance.md) · [🇫🇷 Français](../fr/Feature-Performance.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Performance.md)

# Rendimiento

El cliente predeterminado está ajustado para un alto rendimiento desde el primer
momento y no sacrifica la seguridad: la verificación TLS, la protección contra
SSRF y el enmascaramiento de secretos permanecen activos. Las rutas rápidas están
habilitadas de forma predeterminada — no se necesita una configuración aparte.

## Reutilización de conexiones (keep-alive)

El manejador mantiene un único handle de cURL y lo reutiliza entre intercambios:
entre las solicitudes se llama a `curl_reset` (las opciones se limpian), pero el
pool de conexiones TCP/TLS se conserva. Por eso, las solicitudes repetidas al mismo
host **no realizan una nueva conexión TCP ni un nuevo handshake TLS** — la parte
más costosa en tiempo de una solicitud HTTP. Además, `CURLOPT_TCP_KEEPALIVE` está
habilitado para que la conexión no se corte por un tiempo de espera del
NAT/cortafuegos.

La seguridad no se ve afectada: las opciones TLS (verificación del certificado,
pinning, etc.) se establecen de nuevo en cada intercambio, y keep-alive no reutiliza
una conexión entre parámetros TLS diferentes.

```php
use CloudCastle\Curl\Curl;

// Las solicitudes repetidas al mismo host reutilizan la conexión automáticamente.
$a = Curl::request('https://api.example.com/1')->get();
$b = Curl::request('https://api.example.com/2')->get(); // sin un nuevo handshake
```

## Caché DNS y TLS compartida

De forma predeterminada, el cliente estándar utiliza un pool
[`ShareHandle`](Feature-Share.md) compartido con una caché de sesiones DNS y TLS.
Esto acelera tanto el [pool](Feature-Pool.md) paralelo como los casos en que el
handle se vuelve a crear de todos modos: la resolución de nombres y las sesiones
TLS se reutilizan entre las solicitudes.

## Resolución DNS única en la protección contra SSRF

La protección contra SSRF resuelve el nombre de host para comprobar si su IP
pertenece a rangos internos. Antes, cURL volvía a resolver el mismo nombre al
conectarse — una doble resolución DNS en cada solicitud. Ahora la dirección IP
verificada se fija en la conexión (`CURLOPT_RESOLVE`), por lo que cURL **no resuelve
el nombre por segunda vez** y se conecta exactamente a la dirección verificada.

Esto no solo es más rápido, sino también **más seguro**: cierra la ventana de
suplantación de DNS entre la comprobación y la conexión (DNS-rebinding) — cURL no
puede ir a una dirección distinta de la verificada. Véase también
[Protección contra SSRF](Feature-Ssrf.md).

## Baja sobrecarga de CPU

- El pipeline de middleware se construye una sola vez por cliente, no en cada
  solicitud.
- El modo del receptor del cuerpo (memoria / archivo / manejador de fragmentos) en
  el acumulador de respuesta se calcula de antemano — no se gastan comprobaciones
  de tipo en cada fragmento del cuerpo.
- El cuerpo no se almacena por completo en el búfer durante una
  [descarga](Feature-Streaming.md) en flujo.

## Paralelismo

Para solicitudes masivas, utilice el [pool](Feature-Pool.md) basado en `curl_multi`
con una ventana de concurrencia — ejecuta las solicitudes en paralelo y comparte la
caché DNS/TLS.

## Ciclo de vida de un intercambio

```mermaid
flowchart TD
    A[Solicitud] --> B{¿existe el handle?}
    B -->|no| C[curl_init: crear]
    B -->|sí| D[curl_reset: limpiar opciones, conservar conexiones]
    C --> E[establecer opciones y opciones de seguridad]
    D --> E
    E --> F{¿host ya en el pool de conexiones?}
    F -->|sí| G[reutilizar TCP/TLS]
    F -->|no| H[nueva conexión y handshake]
    G --> I[intercambio]
    H --> I
```

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP/2 | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | empate: 6 |
| HTTP/3 | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | **CloudCastle** |
| curl_share: shared DNS/TLS/connections | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 2 |
| Timings (DNS/TLS/TTFB) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | empate: 4 |
| Concurrency window | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | empate: 4 |
| Transfer speed limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | **CloudCastle** |
| Idle (read) timeout | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 3 |
| **Total** | **7/7** | 4/7 | 5/7 | 1/7 | 1/7 | 3/7 | 0/7 | 5/7 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Performance.md) · [🇬🇧 English](../en/Feature-Performance.md) · [🇩🇪 Deutsch](../de/Feature-Performance.md) · [🇫🇷 Français](../fr/Feature-Performance.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Performance.md)
