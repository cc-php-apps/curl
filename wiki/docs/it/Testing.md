[🇷🇺 Русский](../ru/Testing.md) · [🇬🇧 English](../en/Testing.md) · [🇩🇪 Deutsch](../de/Testing.md) · [🇫🇷 Français](../fr/Testing.md) · [🇪🇸 Español](../es/Testing.md) · **🇮🇹 Italiano**

# Test e qualità

Il pacchetto supera l'intera pipeline di verifiche in un ordine rigoroso. Qualsiasi errore in qualsiasi
passo significa CI rossa.

## Ordine delle verifiche

```mermaid
flowchart LR
    A[parallel-lint] --> B[psalm]
    B --> C[phpstan]
    C --> D[phpmd]
    D --> E[php-cs-fixer]
    E --> F[rector]
    F --> G[deptrac]
    G --> H[infection: mutazioni]
    H --> I[sicurezza]
    I --> J[memoria + perdite]
    J --> K[prestazioni]
    K --> L[qualità/copertura]
```

## Come eseguire in locale

```bash
composer check          # intera pipeline: lint → analisi → stile → architettura → test
composer test           # solo le suite di test (unit + integration + security + load)
composer test:unit      # solo i test unitari
composer test:mutation  # Infection (MSI 100%)
```

## Risultati del pacchetto

| Verifica | Strumento | Risultato |
|---|---|---|
| Sintassi | parallel-lint | ✅ 0 errori |
| Analisi statica | Psalm | ✅ errorLevel 1, 0 errori |
| Analisi statica | PHPStan | ✅ max + strict-rules, 0 errori |
| Mess detection | PHPMD | ✅ 0 violazioni |
| Stile | PHP-CS-Fixer | ✅ PSR-12, 0 segnalazioni |
| Modernizzazione | Rector | ✅ 0 proposte |
| Architettura | Deptrac | ✅ 0 violazioni dei livelli |
| Mutazioni | Infection | ✅ MSI 100%, Covered MSI 100% |
| Copertura | PHPUnit | ✅ 100% delle righe |

## Confronto della qualità con le alternative

| Metrica | 🏆 CloudCastle Curl | Guzzle | Symfony HttpClient | Buzz | PHP-HTTP cURL |
|---|---|---|---|---|---|
| PHPStan | max | ➖ | max | ➖ | ➖ |
| Psalm | errorLevel 1 | ➖ | ➖ | ❌ | ❌ |
| Copertura delle righe | 🏆 100% | ~90% | ~95% | ~85% | ~80% |
| Infection MSI | 🏆 100% | ❌ | ➖ | ❌ | ❌ |
| Dipendenze esterne | 🏆 0 | 3+ | 2+ | 1+ | 2+ |

## Isolamento dalla rete nei test

I test unitari non accedono alla rete: le funzioni `curl_*`, `curl_multi_*`,
`curl_share_*` e le operazioni sui file vengono sostituite a livello di namespace
e delegate a un simulatore deterministico. Ciò produce test rapidi, stabili
e riproducibili, compresi i percorsi di errore (errori di rete, timeout,
superamento della dimensione della risposta). I test di integrazione girano contro il server
integrato locale di PHP.

Legenda: ✅ presente/completo · ➖ parziale · ❌ assente.

---

[🇷🇺 Русский](../ru/Testing.md) · [🇬🇧 English](../en/Testing.md) · [🇩🇪 Deutsch](../de/Testing.md) · [🇫🇷 Français](../fr/Testing.md) · [🇪🇸 Español](../es/Testing.md) · **🇮🇹 Italiano**
