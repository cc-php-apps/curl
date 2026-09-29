[🇷🇺 Русский](../ru/Testing.md) · [🇬🇧 English](../en/Testing.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Testing.md) · [🇪🇸 Español](../es/Testing.md) · [🇮🇹 Italiano](../it/Testing.md)

# Tests und Qualität

Das Paket durchläuft eine vollständige Prüfpipeline in strenger Reihenfolge.
Jeder Fehler in einem beliebigen Schritt führt zu rotem CI.

## Reihenfolge der Prüfungen

```mermaid
flowchart LR
    A[parallel-lint] --> B[psalm]
    B --> C[phpstan]
    C --> D[phpmd]
    D --> E[php-cs-fixer]
    E --> F[rector]
    F --> G[deptrac]
    G --> H[infection: Mutationen]
    H --> I[Sicherheit]
    I --> J[Speicher + Lecks]
    J --> K[Leistung]
    K --> L[Qualität/Abdeckung]
```

## Lokal ausführen

```bash
composer check          # gesamte Pipeline: Lint → Analyse → Stil → Architektur → Tests
composer test           # nur Test-Suites (unit + integration + security + load)
composer test:unit      # nur Unit-Tests
composer test:mutation  # Infection (MSI 100%)
```

## Ergebnisse des Pakets

| Prüfung | Werkzeug | Ergebnis |
|---|---|---|
| Syntax | parallel-lint | ✅ 0 Fehler |
| Statische Analyse | Psalm | ✅ errorLevel 1, 0 Fehler |
| Statische Analyse | PHPStan | ✅ max + strict-rules, 0 Fehler |
| Mess Detection | PHPMD | ✅ 0 Verstöße |
| Stil | PHP-CS-Fixer | ✅ PSR-12, 0 Beanstandungen |
| Modernisierung | Rector | ✅ 0 Vorschläge |
| Architektur | Deptrac | ✅ 0 Schichtverstöße |
| Mutationen | Infection | ✅ MSI 100%, Covered MSI 100% |
| Abdeckung | PHPUnit | ✅ 100% der Zeilen |

## Qualitätsvergleich mit Alternativen

| Metrik | 🏆 CloudCastle Curl | Guzzle | Symfony HttpClient | Buzz | PHP-HTTP cURL |
|---|---|---|---|---|---|
| PHPStan | max | ➖ | max | ➖ | ➖ |
| Psalm | errorLevel 1 | ➖ | ➖ | ❌ | ❌ |
| Zeilenabdeckung | 🏆 100% | ~90% | ~95% | ~85% | ~80% |
| Infection MSI | 🏆 100% | ❌ | ➖ | ❌ | ❌ |
| Externe Abhängigkeiten | 🏆 0 | 3+ | 2+ | 1+ | 2+ |

## Netzwerkisolation in Tests

Unit-Tests greifen nicht auf das Netzwerk zu: Die Funktionen `curl_*`,
`curl_multi_*`, `curl_share_*` sowie Dateioperationen werden auf Ebene des
Namensraums ersetzt und an einen deterministischen Simulator delegiert. Das
ergibt schnelle, stabile und reproduzierbare Tests, einschließlich der
Fehlerpfade (Netzwerkfehler, Timeouts, Überschreiten der Antwortgröße).
Integrationstests laufen gegen den lokalen eingebauten PHP-Server.

Legende: ✅ vorhanden/vollständig · ➖ teilweise · ❌ nicht vorhanden.

---

[🇷🇺 Русский](../ru/Testing.md) · [🇬🇧 English](../en/Testing.md) · **🇩🇪 Deutsch** · [🇫🇷 Français](../fr/Testing.md) · [🇪🇸 Español](../es/Testing.md) · [🇮🇹 Italiano](../it/Testing.md)
