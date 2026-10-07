[🇷🇺 Русский](../ru/Feature-Parsing.md) · [🇬🇧 English](../en/Feature-Parsing.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Parsing.md) · [🇪🇸 Español](../es/Feature-Parsing.md) · [🇮🇹 Italiano](../it/Feature-Parsing.md)

# Antwortkörper parsen

Der Antwortkörper kann als Zeichenkette abgerufen oder in eine Datenstruktur
geparst werden: JSON, XML, YAML oder NEON. Das Parsen übernehmen die
Ökosystem-Bibliotheken [cloud-castle/parser-*](#abhängigkeiten) — mit expliziten
Ausnahmen statt eines stillen `null` und mit Schutz vor unsicherer Eingabe (zum
Beispiel XXE in XML).

## Zeichenkette des Körpers

Die Umwandlung der Antwort in eine Zeichenkette liefert den rohen Körper — dasselbe
wie `body()`:

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://api.example.com/data')->get();

echo $response;          // roher Körper (Response implementiert Stringable)
echo $response->body();  // dasselbe
```

## Explizites Parsen

Wenn das Format im Voraus bekannt ist, rufen Sie die Formatmethode direkt auf:

```php
$data = $response->json();       // Array
$object = $response->json(false); // stdClass statt eines Arrays
$tree = $response->xml();        // Elementbaum als Array
$config = $response->yaml();     // Zuordnung/Liste/Skalar
$config = $response->neon();     // Zuordnung/Liste/Skalar
```

| Methode | Format | Gibt zurück |
|---|---|---|
| `json()` | JSON | Array (oder `stdClass` bei `json(false)`) |
| `xml()` | XML | Array des Elementbaums |
| `yaml()` | YAML | Array, Liste oder Skalar |
| `neon()` | NEON | Array, Liste oder Skalar |

## Automatische Formaterkennung

`parsed()` erkennt das Format des Körpers selbst und parst ihn. Das Format wird aus
dem `Content-Type`-Header entnommen und anhand des Inhalts bestätigt. Gehört das
Format nicht zu JSON/XML/YAML/NEON, wird eine **rohe Zeichenkette** zurückgegeben —
der Körper wird nicht geparst.

```php
$response = Curl::request('https://api.example.com/resource')->get();

$result = $response->parsed();
// application/json  → Array
// application/xml   → Baum-Array
// application/yaml  → Array/Skalar
// application/neon  → Array/Skalar
// sonstiges         → String (Körper wie er ist)
```

Die Erkennung anhand des Inhalts ist vorsichtig: zuverlässig anhand der Struktur
werden nur JSON (`{`/`[`) und XML (`<`) erkannt; YAML und NEON werden ausschließlich
anhand des `Content-Type` bestimmt, da ihre Syntax zu allesfressend ist, um sie zu
erraten.

## Fehler und Mehrdeutigkeit

- Wenn der Körper nicht zum Format passt (`xml()` über Nicht-XML usw.), wird eine
  `ResponseFormatException` ausgelöst (bei `json()` — eine `JsonException`).
- Wenn der `Content-Type`-Header und der Inhalt auf **unterschiedliche** Formate
  hinweisen (zum Beispiel `application/json` bei einem Körper `<root/>`), betrachtet
  `parsed()` das Parsen als mehrdeutig und löst eine `ResponseFormatException` aus —
  anstatt stillschweigend eine der Varianten zu wählen.

```php
use CloudCastle\Curl\Exception\ResponseFormatException;

try {
    $data = $response->parsed();
} catch (ResponseFormatException $e) {
    // Format ist mehrdeutig oder der Körper wurde nicht geparst
}
```

## Abhängigkeiten

Das Parsen stützt sich auf die Bibliotheken des cloud-castle-Ökosystems (werden
zusammen mit dem Paket installiert):

- [`cloud-castle/parser-json`](https://gitverse.ru/cloud-castle/parser-json)
- [`cloud-castle/parser-xml`](https://gitverse.ru/cloud-castle/parser-xml) (benötigt `ext-dom`, `ext-libxml`)
- [`cloud-castle/parser-yaml`](https://gitverse.ru/cloud-castle/parser-yaml)
- [`cloud-castle/parser-neon`](https://gitverse.ru/cloud-castle/parser-neon)

## Lebenszyklus

```mermaid
flowchart TD
    A["parsed()"] --> B[Format anhand Content-Type]
    A --> C[Format anhand Inhalt]
    B --> D{Abgleich}
    C --> D
    D -->|widersprüchlich| E[ResponseFormatException]
    D -->|Format nicht erkannt| F[rohe Zeichenkette des Körpers]
    D -->|json/xml/yaml/neon| G[Parsen durch Parser]
    G -->|Parsing-Fehler| E
    G -->|Erfolg| H[Array / Skalar / stdClass]
```

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| JSON response decoding | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ✅ | ❌ | Gleichstand: 4 |
| XML response decoding | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | Gleichstand: 2 |
| YAML/NEON response decoding | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| gzip/deflate/br decoding | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | Gleichstand: 5 |
| **Gesamt** | **4/4** | 1/4 | 2/4 | 0/4 | 0/4 | 3/4 | 2/4 | 1/4 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Parsing.md) · [🇬🇧 English](../en/Feature-Parsing.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Parsing.md) · [🇪🇸 Español](../es/Feature-Parsing.md) · [🇮🇹 Italiano](../it/Feature-Parsing.md)
