[🇷🇺 Русский](../ru/Quick-start.md) · [🇬🇧 English](../en/Quick-start.md) · [🇩🇪 Deutsch](../de/Quick-start.md) · [🇫🇷 Français](../fr/Quick-start.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Quick-start.md)

# Inicio rápido

## Instalación

```bash
composer require cloud-castle/curl
```

Requisitos: PHP 8.1+, `ext-curl`, `ext-json`, `ext-dom`/`ext-libxml` (para analizar
XML). Junto con el paquete se instalan los analizadores del ecosistema cloud-castle
(`parser-json`/`xml`/`yaml`/`neon`), que se usan para analizar el cuerpo de la respuesta.

## Primera petición

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://api.example.com/status')->get();

echo $response->status();      // 200
echo $response;                // cuerpo bruto de la respuesta (Response es Stringable)
$data = $response->json();     // array a partir de JSON
$auto = $response->parsed();   // análisis automático según Content-Type (JSON/XML/YAML/NEON) o cadena
```

El cuerpo puede analizarse explícitamente con `json()`, `xml()`, `yaml()`, `neon()`, o
bien confiar el formato a la detección automática mediante `parsed()`. Más detalles en
[Análisis de la respuesta](Feature-Parsing.md).

## Métodos y cuerpo

```php
$response = Curl::request('https://api.example.com/users')
    ->withHeader('Accept', 'application/json')
    ->withJson(['name' => 'Ada', 'role' => 'admin'])
    ->post();
```

Están disponibles `get`, `post`, `put`, `patch`, `delete`, `head`, `options`.

## Autenticación

```php
Curl::request($url)->withBearerToken('token')->get();
Curl::request($url)->withBasicAuth('user', 'pass')->get();
```

## Reintentos, tiempos de espera, redirecciones

```php
Curl::request($url)
    ->withTimeout(5.0)
    ->withRetries(3)             // backoff exponencial + Retry-After
    ->withRedirects(5)           // nueva verificación SSRF en cada salto
    ->get();
```

## Pool paralelo

```php
use CloudCastle\Curl\Curl;

$pool = Curl::pool(concurrency: 20);
$pool->add('a', Curl::request('https://a.example')->build());
$pool->add('b', Curl::request('https://b.example')->build());

foreach ($pool->send() as $key => $result) {
    if ($result->isFulfilled()) {
        echo $key, ': ', $result->responseOrThrow()->status(), PHP_EOL;
    }
}
```

## Descarga en streaming a un archivo

```php
Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')   // el cuerpo no se almacena en memoria
    ->withResumeFrom(1024)       // reanudación desde el byte 1024
    ->withProgress(function (int $total, int $done): void {
        // indicador de progreso
    })
    ->get();
```

## Envío de archivos

```php
Curl::request('https://api.example.com/upload')
    ->withMultipart(
        ['title' => 'Informe'],              // campos de texto
        ['document' => '/path/report.pdf']   // archivo (puede ser una lista: files[])
    )
    ->post();
```

Más detalles en [Subida de archivos](Feature-Uploads.md): varios archivos, tipo MIME y
nombre, envío desde memoria, subida en streaming de archivos grandes.

## Siguientes pasos

- [Características](Features.md): una página por característica
- [Comparación con alternativas](Comparison.md)
- [Arquitectura](Architecture.md)
- [Pruebas y calidad](Testing.md)

---

[🇷🇺 Русский](../ru/Quick-start.md) · [🇬🇧 English](../en/Quick-start.md) · [🇩🇪 Deutsch](../de/Quick-start.md) · [🇫🇷 Français](../fr/Quick-start.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Quick-start.md)
