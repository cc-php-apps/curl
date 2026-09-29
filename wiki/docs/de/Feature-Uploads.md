[🇷🇺 Русский](../ru/Feature-Uploads.md) · [🇬🇧 English](../en/Feature-Uploads.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Uploads.md) · [🇪🇸 Español](../es/Feature-Uploads.md) · [🇮🇹 Italiano](../it/Feature-Uploads.md)

# Datei-Uploads

Die Bibliothek versendet Dateien auf zwei Arten:

- **multipart/form-data** — Dateien zusammen mit Textfeldern des Formulars (Upload
  auf einen Server, meist `POST`). Eine einzelne Datei, mehrere Dateien, mehrere
  Dateien in einem Feld, Steuerung von MIME-Typ und Name, Versand aus dem Speicher.
- **Streaming-Upload** — der Anfragekörper ist die gesamte Datei (meist `PUT`); die
  Datei wird als Stream gelesen, ohne in den Speicher geladen zu werden. Siehe auch
  [Streaming](Feature-Streaming.md).

## Eine einzelne Datei

Das erste Argument von `withMultipart()` sind die Textfelder, das zweite die Dateien
(eine Zuordnung „Feldname → Pfad"). Die Boundary und
`Content-Type: multipart/form-data` erzeugt cURL.

```php
use CloudCastle\Curl\Curl;

Curl::request('https://api.example.com/upload')
    ->withMultipart(
        ['title' => 'Augustbericht'], // Textfelder
        ['document' => '/path/report.pdf'] // Datei
    )
    ->post();
```

## Mehrere Dateien

### Unter verschiedenen Feldern

Jede Datei unter ihrem eigenen Feldnamen:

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

### Mehrere Dateien in einem Feld

Wenn der Server ein Array von Dateien in einem einzelnen Feld erwartet (`files[]`),
übergeben Sie eine Liste. Sie wird zu `files[0]`, `files[1]`, … entfaltet — genau
so, wie es ein HTML-Formular mit `<input type="file" name="files[]" multiple>`
senden würde:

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

## MIME-Typ und Dateiname

Eine einfache Pfad-Zeichenkette überlässt die MIME-Typ-Erkennung cURL und nimmt als
Namen des Teils den Basisnamen der Datei. Wenn der Server einen bestimmten
`Content-Type` für den Teil oder einen bestimmten Namen verlangt, umschließen Sie
die Datei mit {@see CloudCastle\Curl\UploadFile}:

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\UploadFile;

Curl::request('https://api.example.com/upload')
    ->withMultipart([], [
        'document' => UploadFile::fromPath(
            '/path/tmp-8a3f.bin', // tatsächlicher Pfad auf der Festplatte
            'application/pdf',    // MIME-Typ des Teils
            'report.pdf',         // zu sendender Dateiname
        ),
    ])
    ->post();
```

`UploadFile` lässt sich beliebig mit Pfad-Zeichenketten mischen und innerhalb einer
Liste für mehrere Dateien in einem Feld verwenden.

## Datei aus dem Speicher

Wenn der Inhalt bereits in einer Variablen vorliegt (eine erzeugte CSV-Datei, ein
Bild aus der Datenbank) und Sie keine temporäre Datei schreiben möchten, verwenden
Sie `UploadFile::fromString()` — die Daten werden direkt über `CURLStringFile`
gesendet, ohne die Festplatte zu berühren:

```php
use CloudCastle\Curl\UploadFile;

$csv = "id,Name\n1,Ada\n2,Grace\n";

Curl::request('https://api.example.com/import')
    ->withMultipart([], [
        'report' => UploadFile::fromString($csv, 'report.csv', 'text/csv'),
    ])
    ->post();
```

## Streaming-Upload einer großen Datei

Wenn der Anfragekörper die Datei selbst ist (kein Formular), verwenden Sie
`withFile()`. Die Datei wird als Stream gelesen und nicht vollständig in den
Speicher geladen; fortsetzbare Uploads (`withResumeFrom()`) und Fortschritt
(`withProgress()`) werden unterstützt.

```php
Curl::request('https://storage.example.com/o/big.iso')
    ->withFile('/path/big.iso', 'application/octet-stream')
    ->put();
```

## Sicherheit

- Der Dateipfad wird beim Zusammenstellen des Körpers auf Lesbarkeit geprüft: eine
  nicht zugängliche Datei oder ein Verzeichnis löst `RequestException` aus, noch
  bevor auf das Netzwerk zugegriffen wird.
- In der Vorschau des Körpers und beim Export in einen `curl`-Befehl wird nur der
  Dateiname angezeigt, nicht dessen Inhalt — so gelangen keine Geheimnisse in Logs
  und Debug-Ausgaben.

## Lebenszyklus

```mermaid
flowchart TD
    A[withMultipart: Felder + Dateien] --> B{Dateiwert}
    B -->|Pfad-Zeichenkette| C[CURLFile aus Pfad]
    B -->|UploadFile::fromPath| D[CURLFile mit MIME/Name]
    B -->|UploadFile::fromString| E[CURLStringFile aus dem Speicher]
    B -->|Liste| F[entfalten zu Name_0, Name_1, …]
    C --> G[Lesbarkeitsprüfung]
    D --> G
    F --> G
    G -->|Datei nicht zugänglich| H[RequestException]
    G -->|ok| I[CURLOPT_POSTFIELDS: multipart/form-data]
    E --> I
    I --> J[cURL setzt Boundary und Content-Type]
```

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Streaming file upload | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 4 |
| multipart/form-data | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 5 |
| Transfer progress | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | Gleichstand: 5 |
| Expect: 100-continue control | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 2 |
| **Gesamt** | **4/4** | **4/4** | 3/4 | 1/4 | 0/4 | 3/4 | 1/4 | 4/4 | Gleichstand: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Uploads.md) · [🇬🇧 English](../en/Feature-Uploads.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Uploads.md) · [🇪🇸 Español](../es/Feature-Uploads.md) · [🇮🇹 Italiano](../it/Feature-Uploads.md)
