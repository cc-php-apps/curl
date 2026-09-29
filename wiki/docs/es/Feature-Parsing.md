[🇷🇺 Русский](../ru/Feature-Parsing.md) · [🇬🇧 English](../en/Feature-Parsing.md) · [🇩🇪 Deutsch](../de/Feature-Parsing.md) · [🇫🇷 Français](../fr/Feature-Parsing.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Parsing.md)

# Análisis del cuerpo de la respuesta

El cuerpo de la respuesta se puede obtener como cadena o analizar en una estructura
de datos: JSON, XML, YAML o NEON. El análisis lo realizan las bibliotecas del
ecosistema [cloud-castle/parser-*](#dependencias) — con excepciones explícitas en
lugar de un `null` silencioso y con protección frente a entradas no seguras (por
ejemplo, XXE en XML).

## Cadena del cuerpo

Convertir la respuesta en cadena devuelve el cuerpo en bruto — lo mismo que `body()`:

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://api.example.com/data')->get();

echo $response;          // cuerpo en bruto (Response implementa Stringable)
echo $response->body();  // lo mismo
```

## Análisis explícito

Cuando el formato se conoce de antemano, llame directamente al método de formato:

```php
$data = $response->json();       // arreglo
$object = $response->json(false); // stdClass en lugar de un arreglo
$tree = $response->xml();        // árbol de elementos como arreglo
$config = $response->yaml();     // mapeo/lista/escalar
$config = $response->neon();     // mapeo/lista/escalar
```

| Método | Formato | Devuelve |
|---|---|---|
| `json()` | JSON | arreglo (o `stdClass` con `json(false)`) |
| `xml()` | XML | arreglo del árbol de elementos |
| `yaml()` | YAML | arreglo, lista o escalar |
| `neon()` | NEON | arreglo, lista o escalar |

## Detección automática del formato

`parsed()` determina por sí mismo el formato del cuerpo y lo analiza. El formato se
toma de la cabecera `Content-Type` y se confirma por el contenido. Si el formato no
corresponde a JSON/XML/YAML/NEON, se devuelve una **cadena en bruto** — el cuerpo no
se analiza.

```php
$response = Curl::request('https://api.example.com/resource')->get();

$result = $response->parsed();
// application/json  → arreglo
// application/xml   → arreglo del árbol
// application/yaml  → arreglo/escalar
// application/neon  → arreglo/escalar
// otro              → cadena (el cuerpo tal cual)
```

La detección por el contenido es prudente: por su estructura solo se reconocen de
forma fiable JSON (`{`/`[`) y XML (`<`); YAML y NEON se detectan únicamente por el
`Content-Type`, ya que su sintaxis es demasiado omnívora para adivinarla.

## Errores y ambigüedad

- Si el cuerpo no corresponde al formato (`xml()` sobre algo que no es XML, etc.), se
  lanza una `ResponseFormatException` (para `json()` — una `JsonException`).
- Si la cabecera `Content-Type` y el contenido apuntan a formatos **distintos** (por
  ejemplo, `application/json` con un cuerpo `<root/>`), `parsed()` considera el
  análisis ambiguo y lanza una `ResponseFormatException` — en lugar de elegir en
  silencio una de las opciones.

```php
use CloudCastle\Curl\Exception\ResponseFormatException;

try {
    $data = $response->parsed();
} catch (ResponseFormatException $e) {
    // el formato es ambiguo o el cuerpo no se pudo analizar
}
```

## Dependencias

El análisis se apoya en las bibliotecas del ecosistema cloud-castle (se instalan
junto con el paquete):

- [`cloud-castle/parser-json`](https://gitverse.ru/cloud-castle/parser-json)
- [`cloud-castle/parser-xml`](https://gitverse.ru/cloud-castle/parser-xml) (requiere `ext-dom`, `ext-libxml`)
- [`cloud-castle/parser-yaml`](https://gitverse.ru/cloud-castle/parser-yaml)
- [`cloud-castle/parser-neon`](https://gitverse.ru/cloud-castle/parser-neon)

## Ciclo de vida

```mermaid
flowchart TD
    A["parsed()"] --> B[formato según Content-Type]
    A --> C[formato según el contenido]
    B --> D{conciliación}
    C --> D
    D -->|se contradicen| E[ResponseFormatException]
    D -->|formato no reconocido| F[cadena en bruto del cuerpo]
    D -->|json/xml/yaml/neon| G[análisis por el parser]
    G -->|error de análisis| E
    G -->|éxito| H[arreglo / escalar / stdClass]
```

## Comparación con alternativas

<!-- FEATURE-COMPARISON:START -->

_Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente._

| Capacidad | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Ganador |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| JSON response decoding | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ✅ | ❌ | empate: 4 |
| XML response decoding | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | empate: 2 |
| YAML/NEON response decoding | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| gzip/deflate/br decoding | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | empate: 5 |
| **Total** | **4/4** | 1/4 | 2/4 | 0/4 | 0/4 | 3/4 | 2/4 | 1/4 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Parsing.md) · [🇬🇧 English](../en/Feature-Parsing.md) · [🇩🇪 Deutsch](../de/Feature-Parsing.md) · [🇫🇷 Français](../fr/Feature-Parsing.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Feature-Parsing.md)
