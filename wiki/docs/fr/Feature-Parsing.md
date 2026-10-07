[🇷🇺 Русский](../ru/Feature-Parsing.md) · [🇬🇧 English](../en/Feature-Parsing.md) · [🇩🇪 Deutsch](../de/Feature-Parsing.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Parsing.md) · [🇮🇹 Italiano](../it/Feature-Parsing.md)

# Analyse du corps de la réponse

Le corps de la réponse peut être obtenu sous forme de chaîne ou analysé en une
structure de données : JSON, XML, YAML ou NEON. L'analyse est assurée par les
bibliothèques de l'écosystème [cloud-castle/parser-*](#dépendances) — avec des
exceptions explicites au lieu d'un `null` silencieux et une protection contre les
entrées non sûres (par exemple, XXE dans XML).

## Chaîne du corps

La conversion de la réponse en chaîne renvoie le corps brut — le même que `body()` :

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://api.example.com/data')->get();

echo $response;          // corps brut (Response implémente Stringable)
echo $response->body();  // la même chose
```

## Analyse explicite

Lorsque le format est connu à l'avance, appelez directement la méthode de format :

```php
$data = $response->json();       // tableau
$object = $response->json(false); // stdClass au lieu d'un tableau
$tree = $response->xml();        // arbre des éléments sous forme de tableau
$config = $response->yaml();     // mappage/liste/scalaire
$config = $response->neon();     // mappage/liste/scalaire
```

| Méthode | Format | Renvoie |
|---|---|---|
| `json()` | JSON | tableau (ou `stdClass` avec `json(false)`) |
| `xml()` | XML | tableau de l'arbre des éléments |
| `yaml()` | YAML | tableau, liste ou scalaire |
| `neon()` | NEON | tableau, liste ou scalaire |

## Détection automatique du format

`parsed()` détermine lui-même le format du corps et l'analyse. Le format est tiré de
l'en-tête `Content-Type` et confirmé par le contenu. Si le format ne relève pas de
JSON/XML/YAML/NEON, une **chaîne brute** est renvoyée — le corps n'est pas analysé.

```php
$response = Curl::request('https://api.example.com/resource')->get();

$result = $response->parsed();
// application/json  → tableau
// application/xml   → tableau de l'arbre
// application/yaml  → tableau/scalaire
// application/neon  → tableau/scalaire
// autre             → chaîne (le corps tel quel)
```

La détection par le contenu est prudente : seuls JSON (`{`/`[`) et XML (`<`) sont
reconnus de façon fiable par leur structure ; YAML et NEON ne sont détectés que par
le `Content-Type`, car leur syntaxe est trop omnivore pour être devinée.

## Erreurs et ambiguïté

- Si le corps ne correspond pas au format (`xml()` sur du non-XML, etc.), une
  `ResponseFormatException` est levée (pour `json()` — une `JsonException`).
- Si l'en-tête `Content-Type` et le contenu indiquent des formats **différents** (par
  exemple, `application/json` avec un corps `<root/>`), `parsed()` considère l'analyse
  comme ambiguë et lève une `ResponseFormatException` — plutôt que de choisir
  silencieusement l'une des options.

```php
use CloudCastle\Curl\Exception\ResponseFormatException;

try {
    $data = $response->parsed();
} catch (ResponseFormatException $e) {
    // format ambigu ou le corps n'a pas pu être analysé
}
```

## Dépendances

L'analyse repose sur les bibliothèques de l'écosystème cloud-castle (installées avec
le paquet) :

- [`cloud-castle/parser-json`](https://gitverse.ru/cloud-castle/parser-json)
- [`cloud-castle/parser-xml`](https://gitverse.ru/cloud-castle/parser-xml) (nécessite `ext-dom`, `ext-libxml`)
- [`cloud-castle/parser-yaml`](https://gitverse.ru/cloud-castle/parser-yaml)
- [`cloud-castle/parser-neon`](https://gitverse.ru/cloud-castle/parser-neon)

## Cycle de vie

```mermaid
flowchart TD
    A["parsed()"] --> B[format selon Content-Type]
    A --> C[format selon le contenu]
    B --> D{concordance}
    C --> D
    D -->|contradiction| E[ResponseFormatException]
    D -->|format non reconnu| F[chaîne brute du corps]
    D -->|json/xml/yaml/neon| G[analyse par le parseur]
    G -->|erreur d'analyse| E
    G -->|succès| H[tableau / scalaire / stdClass]
```

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| JSON response decoding | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ✅ | ❌ | égalité : 4 |
| XML response decoding | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | égalité : 2 |
| YAML/NEON response decoding | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| gzip/deflate/br decoding | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | égalité : 5 |
| **Total** | **4/4** | 1/4 | 2/4 | 0/4 | 0/4 | 3/4 | 2/4 | 1/4 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Parsing.md) · [🇬🇧 English](../en/Feature-Parsing.md) · [🇩🇪 Deutsch](../de/Feature-Parsing.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Parsing.md) · [🇮🇹 Italiano](../it/Feature-Parsing.md)
