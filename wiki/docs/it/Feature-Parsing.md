[🇷🇺 Русский](../ru/Feature-Parsing.md) · [🇬🇧 English](../en/Feature-Parsing.md) · [🇩🇪 Deutsch](../de/Feature-Parsing.md) · [🇫🇷 Français](../fr/Feature-Parsing.md) · [🇪🇸 Español](../es/Feature-Parsing.md) · **🇮🇹 Italiano**

# Analisi del corpo della risposta

Il corpo della risposta può essere ottenuto come stringa o analizzato in una
struttura di dati: JSON, XML, YAML o NEON. L'analisi è svolta dalle librerie
dell'ecosistema [cloud-castle/parser-*](#dipendenze) — con eccezioni esplicite
invece di un `null` silenzioso e con protezione dagli input non sicuri (ad esempio,
XXE in XML).

## Stringa del corpo

La conversione della risposta in stringa restituisce il corpo grezzo — lo stesso di
`body()`:

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://api.example.com/data')->get();

echo $response;          // corpo grezzo (Response implementa Stringable)
echo $response->body();  // lo stesso
```

## Analisi esplicita

Quando il formato è noto in anticipo, chiama direttamente il metodo del formato:

```php
$data = $response->json();       // array
$object = $response->json(false); // stdClass invece di un array
$tree = $response->xml();        // albero degli elementi come array
$config = $response->yaml();     // mappa/lista/scalare
$config = $response->neon();     // mappa/lista/scalare
```

| Metodo | Formato | Restituisce |
|---|---|---|
| `json()` | JSON | array (o `stdClass` con `json(false)`) |
| `xml()` | XML | array dell'albero degli elementi |
| `yaml()` | YAML | array, elenco o scalare |
| `neon()` | NEON | array, elenco o scalare |

## Rilevamento automatico del formato

`parsed()` determina da sé il formato del corpo e lo analizza. Il formato viene preso
dall'intestazione `Content-Type` e confermato dal contenuto. Se il formato non è
JSON/XML/YAML/NEON, viene restituita una **stringa grezza** — il corpo non viene
analizzato.

```php
$response = Curl::request('https://api.example.com/resource')->get();

$result = $response->parsed();
// application/json  → array
// application/xml   → array dell'albero
// application/yaml  → array/scalare
// application/neon  → array/scalare
// altro             → stringa (il corpo così com'è)
```

Il rilevamento in base al contenuto è prudente: per struttura vengono riconosciuti in
modo affidabile solo JSON (`{`/`[`) e XML (`<`); YAML e NEON vengono rilevati
unicamente dal `Content-Type`, poiché la loro sintassi è troppo onnivora per essere
indovinata.

## Errori e ambiguità

- Se il corpo non corrisponde al formato (`xml()` su qualcosa che non è XML, ecc.),
  viene sollevata una `ResponseFormatException` (per `json()` — una `JsonException`).
- Se l'intestazione `Content-Type` e il contenuto indicano formati **diversi** (ad
  esempio, `application/json` con un corpo `<root/>`), `parsed()` considera l'analisi
  ambigua e solleva una `ResponseFormatException` — invece di scegliere
  silenziosamente una delle opzioni.

```php
use CloudCastle\Curl\Exception\ResponseFormatException;

try {
    $data = $response->parsed();
} catch (ResponseFormatException $e) {
    // formato ambiguo o il corpo non è stato analizzato
}
```

## Dipendenze

L'analisi si basa sulle librerie dell'ecosistema cloud-castle (installate insieme al
pacchetto):

- [`cloud-castle/parser-json`](https://gitverse.ru/cloud-castle/parser-json)
- [`cloud-castle/parser-xml`](https://gitverse.ru/cloud-castle/parser-xml) (richiede `ext-dom`, `ext-libxml`)
- [`cloud-castle/parser-yaml`](https://gitverse.ru/cloud-castle/parser-yaml)
- [`cloud-castle/parser-neon`](https://gitverse.ru/cloud-castle/parser-neon)

## Ciclo di vita

```mermaid
flowchart TD
    A["parsed()"] --> B[formato da Content-Type]
    A --> C[formato dal contenuto]
    B --> D{conciliazione}
    C --> D
    D -->|in conflitto| E[ResponseFormatException]
    D -->|formato non riconosciuto| F[stringa grezza del corpo]
    D -->|json/xml/yaml/neon| G[analisi tramite parser]
    G -->|errore di analisi| E
    G -->|successo| H[array / scalare / stdClass]
```

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| JSON response decoding | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ✅ | ❌ | pari: 4 |
| XML response decoding | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | pari: 2 |
| YAML/NEON response decoding | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| gzip/deflate/br decoding | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | pari: 5 |
| **Totale** | **4/4** | 1/4 | 2/4 | 0/4 | 0/4 | 3/4 | 2/4 | 1/4 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Parsing.md) · [🇬🇧 English](../en/Feature-Parsing.md) · [🇩🇪 Deutsch](../de/Feature-Parsing.md) · [🇫🇷 Français](../fr/Feature-Parsing.md) · [🇪🇸 Español](../es/Feature-Parsing.md) · **🇮🇹 Italiano**
