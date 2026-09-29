[🇷🇺 Русский](../ru/Feature-Streaming.md) · [🇬🇧 English](../en/Feature-Streaming.md) · [🇩🇪 Deutsch](../de/Feature-Streaming.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Streaming.md) · [🇮🇹 Italiano](../it/Feature-Streaming.md)

# Transfert en flux

## Téléchargement vers un fichier sans tampon

`withSink()` dirige le corps de la réponse directement vers un fichier ou un
callback — le corps n’est jamais mis intégralement en mémoire tampon. Le
téléchargement d’un fichier de plusieurs gigaoctets se fait ainsi à mémoire
constante.

```php
use CloudCastle\Curl\Curl;

Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')
    ->get();

// ou traitement des fragments en flux
Curl::request('https://example.com/events')
    ->withSink(function (string $chunk): void {
        // traiter le fragment suivant
    })
    ->get();
```

## Reprise du téléchargement (resume)

`withResumeFrom()` reprend le téléchargement à partir du décalage indiqué
(en-tête `Range`), en complétant le fichier de destination existant.

```php
$offset = is_file('/tmp/big.iso') ? filesize('/tmp/big.iso') : 0;

Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')
    ->withResumeFrom((int) $offset)
    ->get();
```

## Progression

```php
Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')
    ->withProgress(function (int $downloadTotal, int $downloadedNow): void {
        // indicateur de progression
    })
    ->get();
```

## Envoi d’un fichier sans tampon

Un corps de type fichier est transmis en flux via `withFile()` (`Body::fromFile()`)
— sans lecture en mémoire. Il s’agit généralement d’un `PUT` ; la reprise et la
progression sont prises en charge.

```php
Curl::request('https://storage.example.com/o/big.iso')
    ->withFile('/tmp/big.iso', 'application/octet-stream')
    ->put();
```

Pour l’envoi de fichiers via un formulaire (`multipart/form-data`), de plusieurs
fichiers et l’envoi depuis la mémoire, voir [Envoi de fichiers](Feature-Uploads.md).

## Cycle de vie

```mermaid
flowchart TD
    A[withSink : fichier ou callback] --> B[withResumeFrom ?]
    B -->|oui| C[en-tête Range + écriture en ajout]
    B -->|non| D[écriture depuis le début / troncature]
    C --> E[réception du corps par fragments]
    D --> E
    E --> F[withProgress : callback à chaque étape]
    F --> G{limite de taille dépassée ?}
    G -->|oui| H[ResponseSizeException]
    G -->|non| I[Response : sinkPath ou corps]
```

## Comparaison avec les alternatives

<!-- FEATURE-COMPARISON:START -->

_Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement._

| Fonctionnalité | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Gagnant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Streaming download to a file | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | égalité : 5 |
| Body chunk callback | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | égalité : 4 |
| Resumable download (Range) | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | égalité : 2 |
| Segmented parallel download | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | égalité : 2 |
| Transfer progress | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | égalité : 5 |
| Response size limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | égalité : 2 |
| Server-Sent Events | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 2 |
| Header inspection before the body | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 3 |
| Early transfer abort | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | égalité : 3 |
| **Total** | **9/9** | 5/9 | 6/9 | 0/9 | 0/9 | 4/9 | 4/9 | 5/9 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Streaming.md) · [🇬🇧 English](../en/Feature-Streaming.md) · [🇩🇪 Deutsch](../de/Feature-Streaming.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Feature-Streaming.md) · [🇮🇹 Italiano](../it/Feature-Streaming.md)
