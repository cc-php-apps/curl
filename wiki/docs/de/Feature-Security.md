[🇷🇺 Русский](../ru/Feature-Security.md) · [🇬🇧 English](../en/Feature-Security.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Security.md) · [🇪🇸 Español](../es/Feature-Security.md) · [🇮🇹 Italiano](../it/Feature-Security.md)

# Sicherheit

Neben dem [SSRF-Schutz](Feature-Ssrf.md) deckt das Paket mehrere weitere typische
Risiken eines HTTP-Clients ab.

## Maskierung von Geheimnissen

Beim Export einer Anfrage als `curl`-Befehl und in Fehlermeldungen werden sensible
Daten (`Authorization`, Tokens, Passwörter in der URL, Cookies) durch `***`
ersetzt — sie können gefahrlos in Logs geschrieben werden.

```php
use CloudCastle\Curl\Curl;

echo Curl::request('https://api.example.com')
    ->withBearerToken('sehr-geheimes-token')
    ->toCurlCommand();   // Authorization ist maskiert
```

## mTLS und Zertifikats-Pinning

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\Tls;

$tls = new Tls(
    clientCert: '/path/client.pem',
    clientKey: '/path/client.key',
    pinnedPublicKey: 'sha256//BASE64…',
);

Curl::request('https://secure.example.com')->withTls($tls)->get();
```

## Begrenzung der Antwortgröße

Die Antwort wird bereits während des Empfangs nach oben begrenzt — ein Schutz vor
Speicherüberlauf durch einen nicht vertrauenswürdigen Server. Bei Überschreitung
wird `ResponseSizeException` geworfen.

```php
Curl::request($url)->withMaxResponseSize(5 * 1024 * 1024)->get(); // 5 MB
```

## Sicheres TLS als Standard

Die Prüfung von Zertifikat und Host ist standardmäßig aktiviert; das Deaktivieren
(`withoutTlsVerification()`) ist nur für die Fehlersuche gedacht.

## Lebenszyklus (Maskierung)

```mermaid
flowchart LR
    A[Anfrage mit Geheimnissen] --> B{Export oder Fehler?}
    B -->|toCurlCommand| C[Redactor: Geheimnisse durch *** ersetzen]
    B -->|Ausnahme| C
    C --> D[sichere Zeichenkette für Logs]
    A -->|tatsächliche Übertragung| E[Geheimnisse gehen nur an den Zielhost]
```

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| mTLS (client certificate) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 4 |
| Public key pinning | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 2 |
| SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| Secret redaction in logs and errors | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Response size limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ✅ | Gleichstand: 2 |
| Minimum TLS version | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 3 |
| Server certificate chain | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 2 |
| **Gesamt** | **7/7** | 2/7 | 5/7 | 0/7 | 0/7 | 1/7 | 1/7 | 5/7 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Security.md) · [🇬🇧 English](../en/Feature-Security.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Security.md) · [🇪🇸 Español](../es/Feature-Security.md) · [🇮🇹 Italiano](../it/Feature-Security.md)
