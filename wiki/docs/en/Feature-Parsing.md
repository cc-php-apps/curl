[🇷🇺 Русский](../ru/Feature-Parsing.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Parsing.md) · [🇫🇷 Français](../fr/Feature-Parsing.md) · [🇪🇸 Español](../es/Feature-Parsing.md) · [🇮🇹 Italiano](../it/Feature-Parsing.md)

# Parsing the response body

The response body can be obtained as a string or parsed into a data structure:
JSON, XML, YAML or NEON. Parsing is performed by the ecosystem libraries
[cloud-castle/parser-*](#dependencies) — with explicit exceptions instead of a
silent `null` and protection against unsafe input (for example, XXE in XML).

## Body string

Casting the response to a string returns the raw body — the same as `body()`:

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://api.example.com/data')->get();

echo $response;          // raw body (Response implements Stringable)
echo $response->body();  // the same
```

## Explicit parsing

When the format is known in advance, call the format method directly:

```php
$data = $response->json();       // array
$object = $response->json(false); // stdClass instead of an array
$tree = $response->xml();        // element tree as an array
$config = $response->yaml();     // mapping/list/scalar
$config = $response->neon();     // mapping/list/scalar
```

| Method | Format | Returns |
|---|---|---|
| `json()` | JSON | array (or `stdClass` with `json(false)`) |
| `xml()` | XML | array of the element tree |
| `yaml()` | YAML | array, list or scalar |
| `neon()` | NEON | array, list or scalar |

## Automatic format detection

`parsed()` detects the body format itself and parses it. The format is taken from
the `Content-Type` header and confirmed by the content. If the format is not
JSON/XML/YAML/NEON, a **raw string** is returned — the body is not parsed.

```php
$response = Curl::request('https://api.example.com/resource')->get();

$result = $response->parsed();
// application/json  → array
// application/xml   → tree array
// application/yaml  → array/scalar
// application/neon  → array/scalar
// anything else     → string (body as is)
```

Content-based detection is conservative: only JSON (`{`/`[`) and XML (`<`) are
reliably recognised by structure; YAML and NEON are detected solely by
`Content-Type`, since their syntax is too all-consuming to guess.

## Errors and ambiguity

- If the body does not match the format (`xml()` over non-XML, and so on), a
  `ResponseFormatException` is thrown (for `json()` — a `JsonException`).
- If the `Content-Type` header and the content point to **different** formats (for
  example, `application/json` with a body of `<root/>`), `parsed()` treats the
  parsing as ambiguous and throws a `ResponseFormatException` — instead of
  silently choosing one of the options.

```php
use CloudCastle\Curl\Exception\ResponseFormatException;

try {
    $data = $response->parsed();
} catch (ResponseFormatException $e) {
    // format is ambiguous or the body did not parse
}
```

## Dependencies

Parsing relies on the cloud-castle ecosystem libraries (installed together with
the package):

- [`cloud-castle/parser-json`](https://gitverse.ru/cloud-castle/parser-json)
- [`cloud-castle/parser-xml`](https://gitverse.ru/cloud-castle/parser-xml) (requires `ext-dom`, `ext-libxml`)
- [`cloud-castle/parser-yaml`](https://gitverse.ru/cloud-castle/parser-yaml)
- [`cloud-castle/parser-neon`](https://gitverse.ru/cloud-castle/parser-neon)

## Lifecycle

```mermaid
flowchart TD
    A["parsed()"] --> B[format from Content-Type]
    A --> C[format from content]
    B --> D{reconciliation}
    C --> D
    D -->|conflict| E[ResponseFormatException]
    D -->|format not recognised| F[raw body string]
    D -->|json/xml/yaml/neon| G[parse with parser]
    G -->|parse error| E
    G -->|success| H[array / scalar / stdClass]
```

## Comparison with alternatives

<!-- FEATURE-COMPARISON:START -->

_Excerpt of the full [comparison table](Comparison.md), generated automatically._

| Capability | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Winner |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| JSON response decoding | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ✅ | ❌ | tie: 4 |
| XML response decoding | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | tie: 2 |
| YAML/NEON response decoding | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| gzip/deflate/br decoding | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | tie: 5 |
| **Total** | **4/4** | 1/4 | 2/4 | 0/4 | 0/4 | 3/4 | 2/4 | 1/4 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Parsing.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Feature-Parsing.md) · [🇫🇷 Français](../fr/Feature-Parsing.md) · [🇪🇸 Español](../es/Feature-Parsing.md) · [🇮🇹 Italiano](../it/Feature-Parsing.md)
