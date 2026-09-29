[🇷🇺 Русский](../ru/Feature-Share.md) · [🇬🇧 English](../en/Feature-Share.md) · [🇩🇪 Deutsch](../de/Feature-Share.md) · [🇫🇷 Français](../fr/Feature-Share.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Share.md)

# Descriptor compartido (`curl_share`)

`ShareHandle` envuelve `curl_share_init` y permite que varias peticiones
reutilicen una caché común: resolución DNS, sesiones TLS, cookies y (donde se
admite) el pool de conexiones. Esto acelera notablemente las series de peticiones
a un mismo host: no es necesario volver a resolver el nombre ni restablecer TLS.

El cliente por defecto (`Client::create()`) ya comparte DNS, sesiones TLS y
conexiones, incluso entre lotes del pool paralelo: un nuevo lote hacia los mismos
hosts no vuelve a abrir las conexiones. Un `ShareHandle` propio es necesario para
cambiar el conjunto de datos compartidos o para compartirlos entre clientes
distintos.

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\ShareHandle;

$share = new ShareHandle(
    shareDns: true,
    shareSsl: true,
    shareCookies: false,
    shareConnections: true,
);

foreach ($paths as $path) {
    Curl::request('https://api.example.com' . $path)
        ->withShare($share)
        ->get();
}

$share->close();  // liberar el recurso cuando la serie haya terminado
```

## Ciclo de vida

```mermaid
flowchart TD
    A[new ShareHandle: elegir qué compartir] --> B[withShare en cada petición]
    B --> C[petición 1: resolución DNS + handshake TLS]
    C --> D[caché DNS/TLS guardada en share]
    D --> E[peticiones 2..N: reutilizan la caché]
    E --> F[close: liberar curl_share]
```

## Cuándo utilizarlo

- Muchas peticiones a uno o varios hosts fijos.
- Se necesita un contexto de cookies común entre peticiones (`shareCookies: true`).
- Es importante minimizar la latencia de los handshakes TLS repetidos.

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| curl_share: shared DNS/TLS/connections | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 2 |
| DNS pinning (resolve) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 2 |
| IPv4/IPv6 selection | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 2 |
| Network interface binding | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 2 |
| **Total** | **4/4** | 1/4 | 3/4 | 0/4 | 0/4 | 0/4 | 0/4 | 4/4 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Share.md) · [🇬🇧 English](../en/Feature-Share.md) · [🇩🇪 Deutsch](../de/Feature-Share.md) · [🇫🇷 Français](../fr/Feature-Share.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Share.md)
