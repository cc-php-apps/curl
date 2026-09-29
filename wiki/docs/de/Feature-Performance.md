[🇷🇺 Русский](../ru/Feature-Performance.md) · [🇬🇧 English](../en/Feature-Performance.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Performance.md) · [🇪🇸 Español](../es/Feature-Performance.md) · [🇮🇹 Italiano](../it/Feature-Performance.md)

# Leistung

Der Standard-Client ist von Haus aus auf hohe Leistung ausgelegt und opfert dabei
keine Sicherheit: TLS-Prüfung, SSRF-Schutz und die Maskierung von Geheimnissen
bleiben aktiv. Die schnellen Pfade sind standardmäßig aktiviert — eine gesonderte
Konfiguration ist nicht erforderlich.

## Wiederverwendung von Verbindungen (keep-alive)

Der Handler hält einen einzigen cURL-Handle und verwendet ihn über Austausche
hinweg wieder: Zwischen den Anfragen wird `curl_reset` aufgerufen (die Optionen
werden gelöscht), der Pool der TCP/TLS-Verbindungen bleibt jedoch erhalten. Daher
führen wiederholte Anfragen an denselben Host **keine neue TCP-Verbindung und
keinen neuen TLS-Handshake aus** — den zeitaufwendigsten Teil einer HTTP-Anfrage.
Zusätzlich ist `CURLOPT_TCP_KEEPALIVE` aktiviert, damit die Verbindung nicht durch
ein Timeout von NAT/Firewall getrennt wird.

Die Sicherheit leidet nicht darunter: Die TLS-Optionen (Zertifikatsprüfung,
Pinning usw.) werden bei jedem Austausch erneut gesetzt, und keep-alive verwendet
eine Verbindung nicht über verschiedene TLS-Parameter hinweg wieder.

```php
use CloudCastle\Curl\Curl;

// Wiederholte Anfragen an denselben Host verwenden die Verbindung automatisch wieder.
$a = Curl::request('https://api.example.com/1')->get();
$b = Curl::request('https://api.example.com/2')->get(); // ohne neuen Handshake
```

## Gemeinsamer DNS- und TLS-Cache

Der Standard-Client verwendet standardmäßig einen gemeinsamen
[`ShareHandle`](Feature-Share.md)-Pool mit einem Cache für DNS- und TLS-Sitzungen.
Das beschleunigt sowohl den parallelen [Pool](Feature-Pool.md) als auch die Fälle,
in denen der Handle doch neu erstellt wird: Namensauflösung und TLS-Sitzungen
werden zwischen den Anfragen wiederverwendet.

## Einheitliche DNS-Auflösung im SSRF-Schutz

Der SSRF-Schutz löst den Hostnamen auf, um dessen IP auf Zugehörigkeit zu internen
Bereichen zu prüfen. Früher löste cURL beim Verbinden denselben Namen erneut auf —
eine doppelte DNS-Auflösung bei jeder Anfrage. Jetzt wird die geprüfte IP-Adresse
in der Verbindung fixiert (`CURLOPT_RESOLVE`), sodass cURL **den Namen kein zweites
Mal auflöst** und sich genau mit der geprüften Adresse verbindet.

Das ist nicht nur schneller, sondern auch **sicherer**: Es schließt das Zeitfenster
für eine DNS-Manipulation zwischen Prüfung und Verbindung (DNS-rebinding) — cURL
kann nicht zu einer anderen als der geprüften Adresse ausweichen. Siehe auch
[SSRF-Schutz](Feature-Ssrf.md).

## Geringer CPU-Overhead

- Die middleware-Pipeline wird einmal pro Client aufgebaut, nicht pro Anfrage.
- Der Modus der Body-Senke (Speicher / Datei / Chunk-Handler) im
  Antwort-Akkumulator wird im Voraus berechnet — für jedes Body-Fragment werden
  keine Typprüfungen aufgewendet.
- Der Body wird beim Streaming-[Download](Feature-Streaming.md) nicht vollständig
  gepuffert.

## Parallelität

Verwenden Sie für Massenanfragen den [Pool](Feature-Pool.md) auf Basis von
`curl_multi` mit einem Nebenläufigkeitsfenster — er führt Anfragen parallel aus und
teilt sich den DNS/TLS-Cache.

## Lebenszyklus eines Austauschs

```mermaid
flowchart TD
    A[Anfrage] --> B{Handle vorhanden?}
    B -->|nein| C[curl_init: erstellen]
    B -->|ja| D[curl_reset: Optionen löschen, Verbindungen behalten]
    C --> E[Optionen und Sicherheitsoptionen setzen]
    D --> E
    E --> F{Host bereits im Verbindungspool?}
    F -->|ja| G[TCP/TLS wiederverwenden]
    F -->|nein| H[neue Verbindung und Handshake]
    G --> I[Austausch]
    H --> I
```

## Vergleich mit Alternativen

<!-- FEATURE-COMPARISON:START -->

_Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt._

| Funktion | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Sieger |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP/2 | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | Gleichstand: 6 |
| HTTP/3 | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | **CloudCastle** |
| curl_share: shared DNS/TLS/connections | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | Gleichstand: 2 |
| Timings (DNS/TLS/TTFB) | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | Gleichstand: 4 |
| Concurrency window | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | Gleichstand: 4 |
| Transfer speed limit | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | **CloudCastle** |
| Idle (read) timeout | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | Gleichstand: 3 |
| **Gesamt** | **7/7** | 4/7 | 5/7 | 1/7 | 1/7 | 3/7 | 0/7 | 5/7 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

[🇷🇺 Русский](../ru/Feature-Performance.md) · [🇬🇧 English](../en/Feature-Performance.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Feature-Performance.md) · [🇪🇸 Español](../es/Feature-Performance.md) · [🇮🇹 Italiano](../it/Feature-Performance.md)
