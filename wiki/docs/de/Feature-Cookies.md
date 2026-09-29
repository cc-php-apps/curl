[🇷🇺 Русский](../ru/Feature-Cookies.md) · [🇬🇧 English](../en/Feature-Cookies.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Cookies.md) · [🇪🇸 Español](../es/Feature-Cookies.md) · [🇮🇹 Italiano](../it/Feature-Cookies.md)

# Cookies (RFC 6265)

`CookieJar` parst `Set-Cookie`-Header, speichert Cookies unter Berücksichtigung
von Domain, Pfad, Lebensdauer und der Flags `Secure`/`HttpOnly` und fügt
passende Cookies automatisch in ausgehende Anfragen ein. Wird als Middleware an
den Client angebunden.

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Cookie\CookieJar;

$jar = new CookieJar();
$client = Client::create()->withCookieJar($jar);

// Nach dem Login setzt der Server Cookies — sie werden in $jar gespeichert…
$client->request('https://example.com/login')
    ->withForm(['user' => 'ada', 'pass' => '…'])
    ->post();

// …und automatisch mit der nächsten Anfrage an dieselbe Domain gesendet.
$client->request('https://example.com/account')->get();
```

## Persistenz

```php
$jar->saveTo('/var/data/cookies.json');   // zwischen Ausführungen speichern
$jar->loadFrom('/var/data/cookies.json'); // wiederherstellen

$jar->clearSession();  // nur Sitzungs-Cookies entfernen
$jar->clear();         // Speicher leeren
```

## Lebenszyklus

```mermaid
flowchart TD
    A[Antwort mit Set-Cookie] --> B[CookieJar: Parsen und Validierung]
    B --> C{Domain/Pfad/Ablauf korrekt?}
    C -->|nein| D[Cookie verwerfen]
    C -->|ja| E[im Speicher ablegen]
    E --> F[nächste Anfrage]
    F --> G[Cookies nach Domain/Pfad/Secure auswählen]
    G --> H[Cookie-Header hinzufügen]
    H --> I[Senden]
```

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Cookie jar (RFC 6265) | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ✅ | ✅ | Gleichstand: 5 |
| Persisting cookies to a file | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 3 |
| cookies.txt (Netscape) format | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 2 |
| **Gesamt** | **3/3** | 2/3 | 0/3 | 1/3 | 0/3 | **3/3** | 1/3 | 3/3 | Gleichstand: 2 |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Cookies.md) · [🇬🇧 English](../en/Feature-Cookies.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Cookies.md) · [🇪🇸 Español](../es/Feature-Cookies.md) · [🇮🇹 Italiano](../it/Feature-Cookies.md)
