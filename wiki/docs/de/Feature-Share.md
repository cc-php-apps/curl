[🇷🇺 Русский](../ru/Feature-Share.md) · [🇬🇧 English](../en/Feature-Share.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Share.md) · [🇪🇸 Español](../es/Feature-Share.md) · [🇮🇹 Italiano](../it/Feature-Share.md)

# Gemeinsam genutztes Handle (`curl_share`)

`ShareHandle` kapselt `curl_share_init` und ermöglicht mehreren Anfragen, einen
gemeinsamen Cache wiederzuverwenden: DNS-Auflösung, TLS-Sitzungen, Cookies und
(sofern unterstützt) den Verbindungspool. Das beschleunigt Serien von Anfragen an
denselben Host spürbar — der Name muss nicht erneut aufgelöst und TLS nicht neu
aufgebaut werden.

Der Standard-Client (`Client::create()`) teilt bereits DNS, TLS-Sitzungen und
Verbindungen — auch zwischen den Durchläufen des parallelen Pools: Ein erneuter
Durchlauf zu denselben Hosts öffnet keine neuen Verbindungen. Ein eigenes
`ShareHandle` wird benötigt, um die Menge der gemeinsam genutzten Daten zu ändern
oder sie zwischen verschiedenen Clients zu teilen.

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\ShareHandle;

$share = new ShareHandle(
    shareDns: true,
    shareSsl: true,
    shareCookies: false,
    shareConnections: true,
);

foreach ($paths as $path) {
    Curl::request('https://api.example.com' . $path)
        ->withShare($share)
        ->get();
}

$share->close();  // Ressource freigeben, wenn die Serie abgeschlossen ist
```

## Lebenszyklus

```mermaid
flowchart TD
    A[new ShareHandle: festlegen, was geteilt wird] --> B[withShare bei jeder Anfrage]
    B --> C[Anfrage 1: DNS-Auflösung + TLS-Handshake]
    C --> D[DNS/TLS-Cache im Share gespeichert]
    D --> E[Anfrage 2..N: verwenden den Cache wieder]
    E --> F[close: curl_share freigeben]
```

## Wann einsetzen

- Viele Anfragen an einen oder mehrere feste Hosts.
- Ein gemeinsamer Cookie-Kontext zwischen Anfragen wird benötigt (`shareCookies: true`).
- Die Minimierung von Latenzen durch wiederholte TLS-Handshakes ist wichtig.

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| curl_share: shared DNS/TLS/connections | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 2 |
| DNS pinning (resolve) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 2 |
| IPv4/IPv6 selection | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 2 |
| Network interface binding | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 2 |
| **Gesamt** | **4/4** | 1/4 | 3/4 | 0/4 | 0/4 | 0/4 | 0/4 | 4/4 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Share.md) · [🇬🇧 English](../en/Feature-Share.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Share.md) · [🇪🇸 Español](../es/Feature-Share.md) · [🇮🇹 Italiano](../it/Feature-Share.md)
