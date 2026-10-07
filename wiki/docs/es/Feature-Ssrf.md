[🇷🇺 Русский](../ru/Feature-Ssrf.md) · [🇬🇧 English](../en/Feature-Ssrf.md) · [🇩🇪 Deutsch](../de/Feature-Ssrf.md) · [🇫🇷 Français](../fr/Feature-Ssrf.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Ssrf.md)

# Protección contra SSRF

SSRF (Server-Side Request Forgery) es un tipo de ataque en el que un atacante
obliga al servidor a acceder a una dirección interna (metadatos de la nube, bases
de datos, paneles de administración). La protección está activada **por defecto**:
la dirección de cada petición y de cada [redirección](Feature-Redirects.md) se
comprueba antes de salir a la red.

Se bloquean:

- los esquemas inseguros (solo se permiten `http`/`https`);
- los rangos de IP privados y de servicio (loopback, RFC 1918, link-local,
  `169.254.0.0/16`, IPv6 ULA, etc.).

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\Exception\SsrfException;

try {
    Curl::request('http://169.254.169.254/latest/meta-data/')->get();
} catch (SsrfException $e) {
    // petición bloqueada antes del envío
}
```

Si realmente es necesario acceder a una red privada (un servicio interno),
permítalo explícitamente para una petición concreta:

```php
Curl::request('http://10.0.0.5/health')
    ->withPrivateNetwork()   // excepción deliberada
    ->get();
```

Para desactivar por completo la protección (no recomendado), use
`withoutSsrfProtection()`.

## Ciclo de vida de la comprobación

```mermaid
flowchart TD
    A[dirección de la petición o redirección] --> B{¿esquema http/https?}
    B -->|no| X[SsrfException]
    B -->|sí| C[resolución del nombre a IP]
    C --> D{¿IP en un rango privado?}
    D -->|sí| E{¿withPrivateNetwork?}
    E -->|no| X
    E -->|sí| F[permitir]
    D -->|no| F
    F --> G[ejecutar el intercambio]
```

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| DNS pinning (resolve) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 2 |
| **Total** | **2/2** | 0/2 | **2/2** | 0/2 | 0/2 | 0/2 | 0/2 | 1/2 | empate: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Ssrf.md) · [🇬🇧 English](../en/Feature-Ssrf.md) · [🇩🇪 Deutsch](../de/Feature-Ssrf.md) · [🇫🇷 Français](../fr/Feature-Ssrf.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Ssrf.md)
