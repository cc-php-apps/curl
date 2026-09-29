[🇷🇺 Русский](../ru/Feature-Redirects.md) · [🇬🇧 English](../en/Feature-Redirects.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Redirects.md) · [🇪🇸 Español](../es/Feature-Redirects.md) · [🇮🇹 Italiano](../it/Feature-Redirects.md)

# Weiterleitungen

Weiterleitungen werden manuell verarbeitet — Hop für Hop — statt über
`CURLOPT_FOLLOWLOCATION`. Das bietet Kontrolle und Sicherheit: **Vor jedem**
Übergang wird die [SSRF-Prüfung](Feature-Ssrf.md) erneut ausgeführt, und bei
einem Hostwechsel werden sensible Header (`Authorization`, Cookies) entfernt,
damit Zugangsdaten nicht an eine fremde Domain gelangen.

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://example.com/legacy')
    ->withRedirects(5)   // maximal 5 Hops
    ->get();

echo $response->effectiveUrl();   // endgültige Adresse nach den Weiterleitungen
```

Weiterleitungen vollständig deaktivieren — `withoutRedirects()`.

## Lebenszyklus

```mermaid
flowchart TD
    A[Anfrage] --> B[Übertragung ausführen]
    B --> C{Antwort 3xx und Location vorhanden?}
    C -->|nein| D[Response zurückgeben]
    C -->|ja| E{Hop-Limit nicht erschöpft?}
    E -->|nein| D
    E -->|ja| F[Zieladresse ermitteln]
    F --> G[erneute SSRF-Prüfung]
    G --> H{Hostwechsel?}
    H -->|ja| I[Authorization und Cookies entfernen]
    H -->|nein| J[Header beibehalten]
    I --> B
    J --> B
```

## Warum nicht CURLOPT_FOLLOWLOCATION

Das integrierte Folgen von Weiterleitungen in cURL prüft das Ziel nicht erneut auf
SSRF und kann Autorisierungs-Header an einen neuen Host senden. Manuelle Hops
schließen beide Risiken aus.

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Redirects | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | Gleichstand: 6 |
| Redirect history | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | Gleichstand: 3 |
| **Gesamt** | **2/2** | **2/2** | 1/2 | 1/2 | 0/2 | 1/2 | **2/2** | 1/2 | Gleichstand: 3 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Redirects.md) · [🇬🇧 English](../en/Feature-Redirects.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Redirects.md) · [🇪🇸 Español](../es/Feature-Redirects.md) · [🇮🇹 Italiano](../it/Feature-Redirects.md)
