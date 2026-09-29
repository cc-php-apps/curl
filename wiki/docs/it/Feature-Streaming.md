[🇷🇺 Русский](../ru/Feature-Streaming.md) · [🇬🇧 English](../en/Feature-Streaming.md) · [🇩🇪 Deutsch](../de/Feature-Streaming.md) · [🇫🇷 Français](../fr/Feature-Streaming.md) · [🇪🇸 Español](../es/Feature-Streaming.md) · **🇮🇹 Italiano**

# Trasferimento in streaming

## Download su file senza buffer

`withSink()` indirizza il corpo della risposta direttamente in un file o in una
callback: il corpo non viene bufferizzato interamente in memoria. In questo modo il
download di un file di diversi gigabyte richiede una quantità di memoria costante.

```php
use CloudCastle\Curl\Curl;

Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')
    ->get();

// oppure elaborazione in streaming dei chunk
Curl::request('https://example.com/events')
    ->withSink(function (string $chunk): void {
        // elaborare il frammento successivo
    })
    ->get();
```

## Ripresa del download (resume)

`withResumeFrom()` riprende il download dall'offset indicato (header `Range`),
accodando i dati al file di destinazione esistente.

```php
$offset = is_file('/tmp/big.iso') ? filesize('/tmp/big.iso') : 0;

Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')
    ->withResumeFrom((int) $offset)
    ->get();
```

## Avanzamento

```php
Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')
    ->withProgress(function (int $downloadTotal, int $downloadedNow): void {
        // indicatore di avanzamento
    })
    ->get();
```

## Upload di file senza buffer

Il corpo costituito da un file viene trasmesso in streaming tramite `withFile()`
(`Body::fromFile()`), senza essere letto in memoria. Di solito si tratta di un `PUT`;
sono supportati la ripresa e l'avanzamento.

```php
Curl::request('https://storage.example.com/o/big.iso')
    ->withFile('/tmp/big.iso', 'application/octet-stream')
    ->put();
```

Per l'upload di file tramite form (`multipart/form-data`), di più file e l'invio dalla
memoria, vedere [Upload di file](Feature-Uploads.md).

## Ciclo di vita

```mermaid
flowchart TD
    A[withSink: file o callback] --> B[withResumeFrom?]
    B -->|sì| C[header Range + scrittura in coda]
    B -->|no| D[scrittura dall'inizio / troncamento]
    C --> E[ricezione del corpo a chunk]
    D --> E
    E --> F[withProgress: callback a ogni passo]
    F --> G{limite di dimensione superato?}
    G -->|sì| H[ResponseSizeException]
    G -->|no| I[Response: sinkPath o corpo]
```

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Streaming download to a file | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | pari: 5 |
| Body chunk callback | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | pari: 4 |
| Resumable download (Range) | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | pari: 2 |
| Segmented parallel download | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | pari: 2 |
| Transfer progress | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | pari: 5 |
| Response size limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | pari: 2 |
| Server-Sent Events | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 2 |
| Header inspection before the body | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 3 |
| Early transfer abort | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | pari: 3 |
| **Totale** | **9/9** | 5/9 | 6/9 | 0/9 | 0/9 | 4/9 | 4/9 | 5/9 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Streaming.md) · [🇬🇧 English](../en/Feature-Streaming.md) · [🇩🇪 Deutsch](../de/Feature-Streaming.md) · [🇫🇷 Français](../fr/Feature-Streaming.md) · [🇪🇸 Español](../es/Feature-Streaming.md) · **🇮🇹 Italiano**
