[🇷🇺 Русский](../ru/Feature-Uploads.md) · [🇬🇧 English](../en/Feature-Uploads.md) · [🇩🇪 Deutsch](../de/Feature-Uploads.md) · [🇫🇷 Français](../fr/Feature-Uploads.md) · [🇪🇸 Español](../es/Feature-Uploads.md) · **🇮🇹 Italiano**

# Caricamento di file

La libreria invia i file in due modi:

- **multipart/form-data** — i file insieme ai campi di testo del modulo (caricamento
  su un server, di solito `POST`). Un singolo file, più file, più file in un unico
  campo, controllo del tipo MIME e del nome, invio dalla memoria.
- **caricamento in streaming** — il corpo della richiesta è l'intero file (di solito
  `PUT`); il file viene letto come flusso senza essere caricato in memoria. Vedi
  anche [Streaming](Feature-Streaming.md).

## Un singolo file

Il primo argomento di `withMultipart()` sono i campi di testo, il secondo i file
(una mappa «nome del campo → percorso»). Il boundary e
`Content-Type: multipart/form-data` vengono generati da cURL.

```php
use CloudCastle\Curl\Curl;

Curl::request('https://api.example.com/upload')
    ->withMultipart(
        ['title' => 'Rapporto di agosto'], // campi di testo
        ['document' => '/path/report.pdf'] // file
    )
    ->post();
```

## Più file

### In campi distinti

Ogni file con il proprio nome di campo:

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

### Più file in un unico campo

Se il server si aspetta un array di file in un unico campo (`files[]`), passa un
elenco. Viene espanso in `files[0]`, `files[1]`, … — esattamente come lo invierebbe
un modulo HTML con `<input type="file" name="files[]" multiple>`:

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

## Tipo MIME e nome del file

Una semplice stringa di percorso lascia a cURL il rilevamento del tipo MIME e prende
come nome della parte il nome di base del file. Quando il server richiede un
`Content-Type` specifico per la parte o un nome particolare, avvolgi il file in
{@see CloudCastle\Curl\UploadFile}:

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\UploadFile;

Curl::request('https://api.example.com/upload')
    ->withMultipart([], [
        'document' => UploadFile::fromPath(
            '/path/tmp-8a3f.bin', // percorso effettivo su disco
            'application/pdf',    // tipo MIME della parte
            'report.pdf',         // nome del file inviato
        ),
    ])
    ->post();
```

`UploadFile` può essere liberamente combinato con stringhe di percorso e usato
all'interno di un elenco per più file in un unico campo.

## File dalla memoria

Quando il contenuto è già in una variabile (un CSV generato, un'immagine dal
database) e preferisci non scrivere un file temporaneo, usa
`UploadFile::fromString()` — i dati vengono inviati direttamente tramite
`CURLStringFile`, senza accedere al disco:

```php
use CloudCastle\Curl\UploadFile;

$csv = "id,nome\n1,Ada\n2,Grace\n";

Curl::request('https://api.example.com/import')
    ->withMultipart([], [
        'report' => UploadFile::fromString($csv, 'report.csv', 'text/csv'),
    ])
    ->post();
```

## Caricamento in streaming di un file di grandi dimensioni

Quando il corpo della richiesta è il file stesso (non un modulo), usa `withFile()`.
Il file viene letto come flusso e non viene caricato interamente in memoria; sono
supportati la ripresa del caricamento (`withResumeFrom()`) e l'avanzamento
(`withProgress()`).

```php
Curl::request('https://storage.example.com/o/big.iso')
    ->withFile('/path/big.iso', 'application/octet-stream')
    ->put();
```

## Sicurezza

- Il percorso del file viene verificato in lettura durante l'assemblaggio del corpo:
  un file non accessibile o una directory generano una `RequestException` prima di
  qualsiasi accesso alla rete.
- Nell'anteprima del corpo e nell'esportazione nel comando `curl` viene mostrato solo
  il nome del file, non il suo contenuto — così i segreti non trapelano nei log e
  nell'output di debug.

## Ciclo di vita

```mermaid
flowchart TD
    A[withMultipart: campi + file] --> B{valore del file}
    B -->|stringa di percorso| C[CURLFile dal percorso]
    B -->|UploadFile::fromPath| D[CURLFile con MIME/nome]
    B -->|UploadFile::fromString| E[CURLStringFile dalla memoria]
    B -->|elenco| F[espandere in nome_0, nome_1, …]
    C --> G[verifica di leggibilità]
    D --> G
    F --> G
    G -->|file non accessibile| H[RequestException]
    G -->|ok| I[CURLOPT_POSTFIELDS: multipart/form-data]
    E --> I
    I --> J[cURL imposta il boundary e Content-Type]
```

## Confronto con le alternative

<!-- FEATURE-COMPARISON:START -->

_Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente._

| Funzionalità | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Vincitore |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Streaming file upload | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | pari: 4 |
| multipart/form-data | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | pari: 5 |
| Transfer progress | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | pari: 5 |
| Expect: 100-continue control | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | pari: 2 |
| **Totale** | **4/4** | **4/4** | 3/4 | 1/4 | 0/4 | 3/4 | 1/4 | 4/4 | pari: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Uploads.md) · [🇬🇧 English](../en/Feature-Uploads.md) · [🇩🇪 Deutsch](../de/Feature-Uploads.md) · [🇫🇷 Français](../fr/Feature-Uploads.md) · [🇪🇸 Español](../es/Feature-Uploads.md) · **🇮🇹 Italiano**
