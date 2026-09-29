[🇷🇺 Русский](../ru/Feature-Uploads.md) · [🇬🇧 English](../en/Feature-Uploads.md) · [🇩🇪 Deutsch](../de/Feature-Uploads.md) · [🇫🇷 Français](../fr/Feature-Uploads.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Uploads.md)

# Subida de archivos

La biblioteca envía archivos de dos maneras:

- **multipart/form-data** — archivos junto con los campos de texto del formulario
  (subida a un servidor, normalmente `POST`). Un solo archivo, varios archivos,
  varios archivos en un mismo campo, control del tipo MIME y del nombre, envío desde
  la memoria.
- **subida en flujo** — el cuerpo de la petición es el archivo completo (normalmente
  `PUT`); el archivo se lee como flujo sin cargarse en memoria. Véase también
  [Streaming](Feature-Streaming.md).

## Un solo archivo

El primer argumento de `withMultipart()` son los campos de texto, el segundo los
archivos (un mapa «nombre de campo → ruta»). El boundary y
`Content-Type: multipart/form-data` los genera cURL.

```php
use CloudCastle\Curl\Curl;

Curl::request('https://api.example.com/upload')
    ->withMultipart(
        ['title' => 'Informe de agosto'], // campos de texto
        ['document' => '/path/report.pdf'] // archivo
    )
    ->post();
```

## Varios archivos

### En campos distintos

Cada archivo bajo su propio nombre de campo:

```php
Curl::request('https://api.example.com/upload')
    ->withMultipart(
        ['user_id' => '42'],
        [
            'avatar'   => '/path/avatar.jpg',
            'passport' => '/path/passport.pdf',
            'contract' => '/path/contract.docx',
        ]
    )
    ->post();
```

### Varios archivos en un mismo campo

Si el servidor espera un arreglo de archivos en un único campo (`files[]`), pase una
lista. Se despliega en `files[0]`, `files[1]`, … — igual que lo enviaría un
formulario HTML con `<input type="file" name="files[]" multiple>`:

```php
Curl::request('https://api.example.com/gallery')
    ->withMultipart([], [
        'files' => [
            '/path/photo1.jpg',
            '/path/photo2.jpg',
            '/path/photo3.jpg',
        ],
    ])
    ->post();
```

## Tipo MIME y nombre de archivo

Una simple cadena de ruta deja la detección del tipo MIME a cURL y toma como nombre
de la parte el nombre base del archivo. Cuando el servidor exige un `Content-Type`
concreto para la parte o un nombre determinado, envuelva el archivo en
{@see CloudCastle\Curl\UploadFile}:

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\UploadFile;

Curl::request('https://api.example.com/upload')
    ->withMultipart([], [
        'document' => UploadFile::fromPath(
            '/path/tmp-8a3f.bin', // ruta real en el disco
            'application/pdf',    // tipo MIME de la parte
            'report.pdf',         // nombre de archivo enviado
        ),
    ])
    ->post();
```

`UploadFile` puede mezclarse libremente con cadenas de ruta y usarse dentro de una
lista para varios archivos en un mismo campo.

## Archivo desde la memoria

Cuando el contenido ya está en una variable (un CSV generado, una imagen de la base
de datos) y prefiere no escribir un archivo temporal, use `UploadFile::fromString()`
— los datos se envían directamente a través de `CURLStringFile`, sin acceder al
disco:

```php
use CloudCastle\Curl\UploadFile;

$csv = "id,nombre\n1,Ada\n2,Grace\n";

Curl::request('https://api.example.com/import')
    ->withMultipart([], [
        'report' => UploadFile::fromString($csv, 'report.csv', 'text/csv'),
    ])
    ->post();
```

## Subida en flujo de un archivo grande

Cuando el cuerpo de la petición es el propio archivo (no un formulario), use
`withFile()`. El archivo se lee como flujo y no se carga por completo en memoria; se
admiten la reanudación de la subida (`withResumeFrom()`) y el progreso
(`withProgress()`).

```php
Curl::request('https://storage.example.com/o/big.iso')
    ->withFile('/path/big.iso', 'application/octet-stream')
    ->put();
```

## Seguridad

- La ruta del archivo se comprueba en cuanto a legibilidad al ensamblar el cuerpo:
  un archivo inaccesible o un directorio provocan una `RequestException` antes de
  cualquier acceso a la red.
- En la vista previa del cuerpo y en la exportación al comando `curl` solo se muestra
  el nombre del archivo, no su contenido — así los secretos no se filtran a los
  registros ni a la salida de depuración.

## Ciclo de vida

```mermaid
flowchart TD
    A[withMultipart: campos + archivos] --> B{valor del archivo}
    B -->|cadena de ruta| C[CURLFile desde la ruta]
    B -->|UploadFile::fromPath| D[CURLFile con MIME/nombre]
    B -->|UploadFile::fromString| E[CURLStringFile desde la memoria]
    B -->|lista| F[desplegar en nombre_0, nombre_1, …]
    C --> G[comprobación de legibilidad]
    D --> G
    F --> G
    G -->|archivo inaccesible| H[RequestException]
    G -->|ok| I[CURLOPT_POSTFIELDS: multipart/form-data]
    E --> I
    I --> J[cURL define el boundary y Content-Type]
```

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Streaming file upload | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | empate: 4 |
| multipart/form-data | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | empate: 5 |
| Transfer progress | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | empate: 5 |
| Expect: 100-continue control | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | empate: 2 |
| **Total** | **4/4** | **4/4** | 3/4 | 1/4 | 0/4 | 3/4 | 1/4 | 4/4 | empate: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Uploads.md) · [🇬🇧 English](../en/Feature-Uploads.md) · [🇩🇪 Deutsch](../de/Feature-Uploads.md) · [🇫🇷 Français](../fr/Feature-Uploads.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Uploads.md)
