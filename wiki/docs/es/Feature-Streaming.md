[🇷🇺 Русский](../ru/Feature-Streaming.md) · [🇬🇧 English](../en/Feature-Streaming.md) · [🇩🇪 Deutsch](../de/Feature-Streaming.md) · [🇫🇷 Français](../fr/Feature-Streaming.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Streaming.md)

# Transmisión en flujo

## Descarga a un archivo sin búfer

`withSink()` dirige el cuerpo de la respuesta directamente a un archivo o a un
callback: el cuerpo no se almacena por completo en memoria. Así, descargar un
archivo de varios gigabytes consume una cantidad de memoria constante.

```php
use CloudCastle\Curl\Curl;

Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')
    ->get();

// o bien procesamiento de los fragmentos en flujo
Curl::request('https://example.com/events')
    ->withSink(function (string $chunk): void {
        // procesar el siguiente fragmento
    })
    ->get();
```

## Reanudación de la descarga (resume)

`withResumeFrom()` continúa la descarga desde el desplazamiento indicado (cabecera
`Range`), añadiendo los datos al archivo de destino existente.

```php
$offset = is_file('/tmp/big.iso') ? filesize('/tmp/big.iso') : 0;

Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')
    ->withResumeFrom((int) $offset)
    ->get();
```

## Progreso

```php
Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')
    ->withProgress(function (int $downloadTotal, int $downloadedNow): void {
        // indicador de progreso
    })
    ->get();
```

## Subida de un archivo sin búfer

El cuerpo de tipo archivo se transmite en flujo mediante `withFile()`
(`Body::fromFile()`), sin leerlo en memoria. Normalmente se usa `PUT`; se admiten
la reanudación y el progreso.

```php
Curl::request('https://storage.example.com/o/big.iso')
    ->withFile('/tmp/big.iso', 'application/octet-stream')
    ->put();
```

Para subir archivos mediante formulario (`multipart/form-data`), varios archivos o
envíos desde memoria, consulte [Subida de archivos](Feature-Uploads.md).

## Ciclo de vida

```mermaid
flowchart TD
    A[withSink: archivo o callback] --> B[¿withResumeFrom?]
    B -->|sí| C[cabecera Range + escritura al final]
    B -->|no| D[escritura desde el inicio / truncado]
    C --> E[recepción del cuerpo por fragmentos]
    D --> E
    E --> F[withProgress: callback en cada paso]
    F --> G{¿se ha superado el límite de tamaño?}
    G -->|sí| H[ResponseSizeException]
    G -->|no| I[Response: sinkPath o cuerpo]
```

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Streaming download to a file | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | empate: 5 |
| Body chunk callback | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | empate: 4 |
| Resumable download (Range) | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | empate: 2 |
| Segmented parallel download | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | empate: 2 |
| Transfer progress | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | empate: 5 |
| Response size limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | empate: 2 |
| Server-Sent Events | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 2 |
| Header inspection before the body | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 3 |
| Early transfer abort | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | empate: 3 |
| **Total** | **9/9** | 5/9 | 6/9 | 0/9 | 0/9 | 4/9 | 4/9 | 5/9 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Streaming.md) · [🇬🇧 English](../en/Feature-Streaming.md) · [🇩🇪 Deutsch](../de/Feature-Streaming.md) · [🇫🇷 Français](../fr/Feature-Streaming.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Streaming.md)
