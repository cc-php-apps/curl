[🇷🇺 Русский](../ru/Feature-Ssrf.md) · [🇬🇧 English](../en/Feature-Ssrf.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Ssrf.md) · [🇪🇸 Español](../es/Feature-Ssrf.md) · [🇮🇹 Italiano](../it/Feature-Ssrf.md)

# SSRF-Schutz

SSRF (Server-Side Request Forgery) ist eine Angriffsklasse, bei der ein Angreifer
den Server dazu bringt, eine interne Adresse aufzurufen (Cloud-Metadaten,
Datenbanken, Administrationsoberflächen). Der Schutz ist **standardmäßig**
aktiviert: Die Adresse jeder Anfrage und jeder [Weiterleitung](Feature-Redirects.md)
wird geprüft, bevor eine Netzwerkverbindung aufgebaut wird.

Blockiert werden:

- unsichere Schemata (erlaubt sind nur `http`/`https`);
- private und reservierte IP-Bereiche (Loopback, RFC 1918, Link-Local,
  `169.254.0.0/16`, IPv6 ULA usw.).

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\Exception\SsrfException;

try {
    Curl::request('http://169.254.169.254/latest/meta-data/')->get();
} catch (SsrfException $e) {
    // Anfrage wurde vor dem Senden blockiert
}
```

Ist der Zugriff auf ein privates Netz tatsächlich erforderlich (interner Dienst),
erlauben Sie ihn ausdrücklich für die jeweilige Anfrage:

```php
Curl::request('http://10.0.0.5/health')
    ->withPrivateNetwork()   // bewusste Ausnahme
    ->get();
```

Den Schutz vollständig aufheben (nicht empfohlen) — `withoutSsrfProtection()`.

## Lebenszyklus der Prüfung

```mermaid
flowchart TD
    A[Adresse der Anfrage oder Weiterleitung] --> B{Schema http/https?}
    B -->|nein| X[SsrfException]
    B -->|ja| C[Namen in IP auflösen]
    C --> D{IP im privaten Bereich?}
    D -->|ja| E{withPrivateNetwork?}
    E -->|nein| X
    E -->|ja| F[durchlassen]
    D -->|nein| F
    F --> G[Übertragung ausführen]
```

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| SSRF protection | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 2 |
| DNS pinning (resolve) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 2 |
| **Gesamt** | **2/2** | 0/2 | **2/2** | 0/2 | 0/2 | 0/2 | 0/2 | 1/2 | Gleichstand: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Ssrf.md) · [🇬🇧 English](../en/Feature-Ssrf.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Ssrf.md) · [🇪🇸 Español](../es/Feature-Ssrf.md) · [🇮🇹 Italiano](../it/Feature-Ssrf.md)
