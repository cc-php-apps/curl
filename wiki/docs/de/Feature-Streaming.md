[🇷🇺 Русский](../ru/Feature-Streaming.md) · [🇬🇧 English](../en/Feature-Streaming.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Streaming.md) · [🇪🇸 Español](../es/Feature-Streaming.md) · [🇮🇹 Italiano](../it/Feature-Streaming.md)

# Streaming-Übertragung

## Download in eine Datei ohne Puffer

`withSink()` leitet den Antwortrumpf direkt in eine Datei oder einen Callback —
der Rumpf wird nicht vollständig im Speicher gepuffert. So kommt der Download einer
Datei von mehreren Gigabyte mit konstantem Speicherbedarf aus.

```php
use CloudCastle\Curl\Curl;

Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')
    ->get();

// oder Streaming-Verarbeitung von Chunks
Curl::request('https://example.com/events')
    ->withSink(function (string $chunk): void {
        // nächstes Fragment verarbeiten
    })
    ->get();
```

## Fortsetzen eines Downloads (Resume)

`withResumeFrom()` setzt den Download ab dem angegebenen Offset fort (Header
`Range`) und hängt die Daten an die bestehende Zieldatei an.

```php
$offset = is_file('/tmp/big.iso') ? filesize('/tmp/big.iso') : 0;

Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')
    ->withResumeFrom((int) $offset)
    ->get();
```

## Fortschritt

```php
Curl::request('https://example.com/big.iso')
    ->withSink('/tmp/big.iso')
    ->withProgress(function (int $downloadTotal, int $downloadedNow): void {
        // Fortschrittsanzeige
    })
    ->get();
```

## Upload einer Datei ohne Puffer

Ein Datei-Rumpf wird über `withFile()` (`Body::fromFile()`) als Stream übertragen —
ohne ihn in den Speicher einzulesen. In der Regel handelt es sich um `PUT`;
Fortsetzen und Fortschritt werden unterstützt.

```php
Curl::request('https://storage.example.com/o/big.iso')
    ->withFile('/tmp/big.iso', 'application/octet-stream')
    ->put();
```

Zum Hochladen von Dateien über ein Formular (`multipart/form-data`), mehreren
Dateien und dem Senden aus dem Speicher siehe [Datei-Uploads](Feature-Uploads.md).

## Lebenszyklus

```mermaid
flowchart TD
    A[withSink: Datei oder Callback] --> B[withResumeFrom?]
    B -->|ja| C[Header Range + Anhängen]
    B -->|nein| D[Schreiben von Anfang an / Kürzen]
    C --> E[Empfang des Rumpfs in Chunks]
    D --> E
    E --> F[withProgress: Callback bei jedem Schritt]
    F --> G{Größenlimit überschritten?}
    G -->|ja| H[ResponseSizeException]
    G -->|nein| I[Response: sinkPath oder Rumpf]
```

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Streaming download to a file | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | Gleichstand: 5 |
| Body chunk callback | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | Gleichstand: 4 |
| Resumable download (Range) | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 2 |
| Segmented parallel download | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | Gleichstand: 2 |
| Transfer progress | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | Gleichstand: 5 |
| Response size limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | Gleichstand: 2 |
| Server-Sent Events | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| Header inspection before the body | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 3 |
| Early transfer abort | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 3 |
| **Gesamt** | **9/9** | 5/9 | 6/9 | 0/9 | 0/9 | 4/9 | 4/9 | 5/9 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Streaming.md) · [🇬🇧 English](../en/Feature-Streaming.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Streaming.md) · [🇪🇸 Español](../es/Feature-Streaming.md) · [🇮🇹 Italiano](../it/Feature-Streaming.md)
