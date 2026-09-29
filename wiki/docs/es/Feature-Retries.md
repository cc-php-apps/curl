[🇷🇺 Русский](../ru/Feature-Retries.md) · [🇬🇧 English](../en/Feature-Retries.md) · [🇩🇪 Deutsch](../de/Feature-Retries.md) · [🇫🇷 Français](../fr/Feature-Retries.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Retries.md)

# Reintentos con backoff exponencial

El reintento se realiza ante un error de red y ante respuestas que el servidor
considera temporales (por defecto `429`, `500`, `502`, `503`, `504`). El retardo
crece exponencialmente con jitter y, si existe la cabecera `Retry-After`, se
respeta el tiempo de espera indicado por el servidor.

```php
use CloudCastle\Curl\Curl;

Curl::request('https://api.example.com/orders')
    ->withRetries(3)   // hasta 3 reintentos
    ->post();
```

El ajuste fino de los retardos se realiza mediante `Backoff`, y la política (qué
respuestas reintentar) mediante `RetryPolicy`:

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\Retry\Backoff;

Curl::request($url)
    ->withRetries(5, new Backoff(baseDelay: 0.2, multiplier: 2.0, maxDelay: 10.0))
    ->get();
```

## Ciclo de vida

```mermaid
flowchart TD
    A[petición] --> B[ejecutar el intercambio]
    B --> C{¿éxito o respuesta no reintentable?}
    C -->|sí| D[devolver Response]
    C -->|no| E{¿quedan intentos?}
    E -->|no| F[devolver la última respuesta / lanzar excepción]
    E -->|sí| G{¿hay Retry-After?}
    G -->|sí| H[esperar el tiempo indicado por el servidor]
    G -->|no| I[esperar base × multiplier^intento + jitter]
    H --> B
    I --> B
```

## Retry-After

Se admiten ambos formatos de la cabecera: número de segundos y fecha HTTP. El
retardo indicado por el servidor tiene prioridad sobre el calculado, lo que reduce
el riesgo de agravar la sobrecarga del servicio.

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Request retries | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | empate: 4 |
| Exponential backoff with jitter | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| Retry-After support | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| **Total** | **3/3** | 1/3 | **3/3** | 0/3 | 0/3 | 1/3 | 0/3 | 0/3 | empate: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Retries.md) · [🇬🇧 English](../en/Feature-Retries.md) · [🇩🇪 Deutsch](../de/Feature-Retries.md) · [🇫🇷 Français](../fr/Feature-Retries.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Retries.md)
