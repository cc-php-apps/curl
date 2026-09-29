[🇷🇺 Русский](../ru/Feature-Redirects.md) · [🇬🇧 English](../en/Feature-Redirects.md) · [🇩🇪 Deutsch](../de/Feature-Redirects.md) · [🇫🇷 Français](../fr/Feature-Redirects.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Redirects.md)

# Redirecciones

Las redirecciones se procesan manualmente, salto a salto, en lugar de usar
`CURLOPT_FOLLOWLOCATION`. Esto aporta control y seguridad: **antes de cada**
salto se vuelve a ejecutar la [comprobación SSRF](Feature-Ssrf.md), y al cambiar
de host se eliminan las cabeceras sensibles (`Authorization`, cookies) para que
las credenciales no se filtren a un dominio ajeno.

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://example.com/legacy')
    ->withRedirects(5)   // máximo 5 saltos
    ->get();

echo $response->effectiveUrl();   // dirección final tras las redirecciones
```

Para desactivar por completo las redirecciones, use `withoutRedirects()`.

## Ciclo de vida

```mermaid
flowchart TD
    A[petición] --> B[ejecutar el intercambio]
    B --> C{¿respuesta 3xx con Location?}
    C -->|no| D[devolver Response]
    C -->|sí| E{¿no se ha agotado el límite de saltos?}
    E -->|no| D
    E -->|sí| F[construir la dirección de destino]
    F --> G[nueva comprobación SSRF]
    G --> H{¿cambio de host?}
    H -->|sí| I[eliminar Authorization y cookies]
    H -->|no| J[conservar las cabeceras]
    I --> B
    J --> B
```

## Por qué no CURLOPT_FOLLOWLOCATION

El seguimiento integrado de cURL no vuelve a comprobar el destino frente a SSRF y
puede enviar las cabeceras de autorización al nuevo host. Los saltos manuales
eliminan ambos riesgos.

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Redirects | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | empate: 6 |
| Redirect history | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | empate: 3 |
| **Total** | **2/2** | **2/2** | 1/2 | 1/2 | 0/2 | 1/2 | **2/2** | 1/2 | empate: 3 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Redirects.md) · [🇬🇧 English](../en/Feature-Redirects.md) · [🇩🇪 Deutsch](../de/Feature-Redirects.md) · [🇫🇷 Français](../fr/Feature-Redirects.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Redirects.md)
