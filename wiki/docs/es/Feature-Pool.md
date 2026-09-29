[🇷🇺 Русский](../ru/Feature-Pool.md) · [🇬🇧 English](../en/Feature-Pool.md) · [🇩🇪 Deutsch](../de/Feature-Pool.md) · [🇫🇷 Français](../fr/Feature-Pool.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Pool.md)

# Pool paralelo

El pool ejecuta peticiones independientes de forma simultánea sobre `curl_multi`,
pero mantiene como máximo `concurrency` intercambios activos a la vez. Un slot se
libera en cuanto termina una petición y se ocupa de inmediato con la siguiente de
la cola: así se logra el máximo rendimiento sin una avalancha de conexiones
simultáneas. El fallo de una petición no interrumpe las demás: el resultado de
cada una es independiente (`PoolResult`).

Antes de añadirse, cada petición pasa por la [protección contra SSRF](Feature-Ssrf.md).
La cola se consume al llamar a `send()`, tras lo cual el pool queda listo para un
nuevo conjunto de peticiones.

```php
use CloudCastle\Curl\Curl;

$pool = Curl::pool(concurrency: 20);

foreach ($urls as $key => $url) {
    $pool->add($key, Curl::request($url)->build());
}

foreach ($pool->send() as $key => $result) {
    if ($result->isFulfilled()) {
        echo $key, ': ', $result->responseOrThrow()->status(), PHP_EOL;
    } else {
        echo $key, ' — error: ', $result->error()?->getMessage(), PHP_EOL;
    }
}
```

## Ciclo de vida

```mermaid
flowchart TD
    A[add/addRequest: cola] --> B[send / stream]
    B --> C[curl_multi_init + recepción de server push, si está activado]
    C --> D[fill: ocupar los slots libres ≤ concurrency]
    D --> E{¿hay intercambios activos?}
    E -->|sí| F[curl_multi_exec + select]
    F --> G[info_read: finalizados]
    G --> H[complete: construir PoolResult]
    H --> J[entregar el resultado mediante el generador]
    J --> D
    E -->|no| I[liberar los descriptores, finalizar]
```

## Ventana de concurrencia

El número de intercambios simultáneos nunca supera `concurrency`,
independientemente del tamaño de la cola. Esto protege tanto al cliente como al
servidor de la sobrecarga; el valor se ajusta al ancho de banda y a los límites
del destinatario.

## Resultados a medida que están listos

`stream()` es un generador que entrega pares «clave → `PoolResult`» en orden de
finalización, sin acumular todas las respuestas en memoria; `send()` los reúne en
un array. Salir anticipadamente del bucle libera correctamente los descriptores
no finalizados.

## HTTP/2 server push

`acceptServerPush()` activa la multiplexación y la recepción de los recursos que
el servidor envía por iniciativa propia: cada recurso aceptado se entrega como un
resultado independiente con la clave `push:<URL>`. Más información en
[HTTP/2 server push](Feature-Server-push.md).

## Integración en un event loop

`tick()` realiza un paso no bloqueante del intercambio: transfiere los datos ya
disponibles y devuelve de inmediato los resultados finalizados en ese paso. Así el
pool funciona dentro de cualquier bucle de eventos (ReactPHP, Revolt/Amp,
temporizadores de Swoole) sin bloquearlo; `isIdle()` indica que la cola está vacía
y la ejecución ha terminado. Mientras una ejecución no bloqueante está en curso,
se prohíbe usar `send()`/`stream()` bloqueantes (`LogicException`).

```php
$loop->addPeriodicTimer(0.001, function () use ($pool): void {
    foreach ($pool->tick() as $key => $result) {
        handle($key, $result);
    }
});
```

```mermaid
flowchart LR
    A[tick] --> B{¿ejecución en curso?}
    B -->|no| C[tomar la cola, fill]
    B -->|sí| D[curl_multi_exec + select 0 s]
    C --> D
    D --> E[finalizados → PoolResult, fill]
    E --> F{¿quedan intercambios?}
    F -->|sí| G[devolver los resultados listos]
    F -->|no| H[cerrar el descriptor multi, isIdle = true]
    H --> G
```

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Concurrent requests (curl_multi) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | empate: 7 |
| Concurrency window | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | empate: 4 |
| Pool results as they complete | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | empate: 5 |
| Promises / async API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | empate: 4 |
| HTTP/2 server push | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | empate: 3 |
| Non-blocking tick for event loops | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 3 |
| **Total** | **6/6** | 5/6 | **6/6** | 3/6 | 2/6 | 3/6 | 1/6 | 2/6 | empate: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Pool.md) · [🇬🇧 English](../en/Feature-Pool.md) · [🇩🇪 Deutsch](../de/Feature-Pool.md) · [🇫🇷 Français](../fr/Feature-Pool.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Pool.md)
