[🇷🇺 Русский](../ru/Feature-Retries.md) · [🇬🇧 English](../en/Feature-Retries.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Retries.md) · [🇪🇸 Español](../es/Feature-Retries.md) · [🇮🇹 Italiano](../it/Feature-Retries.md)

# Wiederholungen mit exponentiellem Backoff

Eine Wiederholung erfolgt bei einem Netzwerkfehler sowie bei Antworten, die der
Server als vorübergehend kennzeichnet (standardmäßig `429`, `500`, `502`, `503`, `504`).
Die Verzögerung wächst exponentiell mit Jitter, und ist ein `Retry-After`-Header
vorhanden, wird die vom Server angegebene Wartezeit berücksichtigt.

```php
use CloudCastle\Curl\Curl;

Curl::request('https://api.example.com/orders')
    ->withRetries(3)   // bis zu 3 Wiederholungen
    ->post();
```

Die Verzögerungen lassen sich über `Backoff` feinjustieren, die Richtlinie (welche
Antworten wiederholt werden) über `RetryPolicy`:

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\Retry\Backoff;

Curl::request($url)
    ->withRetries(5, new Backoff(baseDelay: 0.2, multiplier: 2.0, maxDelay: 10.0))
    ->get();
```

## Lebenszyklus

```mermaid
flowchart TD
    A[Anfrage] --> B[Übertragung ausführen]
    B --> C{Erfolg oder nicht wiederholbare Antwort?}
    C -->|ja| D[Response zurückgeben]
    C -->|nein| E{Versuche übrig?}
    E -->|nein| F[letzte Antwort zurückgeben / Ausnahme werfen]
    E -->|ja| G{Retry-After vorhanden?}
    G -->|ja| H[vom Server angegebene Zeit warten]
    G -->|nein| I[base × multiplier^Versuch + Jitter warten]
    H --> B
    I --> B
```

## Retry-After

Beide Formate des Headers werden unterstützt: eine Anzahl von Sekunden und ein
HTTP-Datum. Die vom Server angegebene Verzögerung hat Vorrang vor der berechneten —
das verringert das Risiko, eine Überlastung des Dienstes zu verschärfen.

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Request retries | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | Gleichstand: 4 |
| Exponential backoff with jitter | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| Retry-After support | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| **Gesamt** | **3/3** | 1/3 | **3/3** | 0/3 | 0/3 | 1/3 | 0/3 | 0/3 | Gleichstand: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Retries.md) · [🇬🇧 English](../en/Feature-Retries.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Retries.md) · [🇪🇸 Español](../es/Feature-Retries.md) · [🇮🇹 Italiano](../it/Feature-Retries.md)
