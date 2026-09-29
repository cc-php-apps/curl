[🇷🇺 Русский](../ru/Testing.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Testing.md) · [🇫🇷 Français](../fr/Testing.md) · [🇪🇸 Español](../es/Testing.md) · [🇮🇹 Italiano](../it/Testing.md)

# Testing and quality

The package passes a full chain of checks in a strict order. Any failure at any
step means a red CI.

## Order of checks

```mermaid
flowchart LR
    A[parallel-lint] --> B[psalm]
    B --> C[phpstan]
    C --> D[phpmd]
    D --> E[php-cs-fixer]
    E --> F[rector]
    F --> G[deptrac]
    G --> H[infection: mutations]
    H --> I[security]
    I --> J[memory + leaks]
    J --> K[performance]
    K --> L[quality/coverage]
```

## Running locally

```bash
composer check          # the whole chain: lint → analysis → style → architecture → tests
composer test           # test suites only (unit + integration + security + load)
composer test:unit      # unit tests only
composer test:mutation  # Infection (MSI 100%)
```

## Package results

| Check | Tool | Result |
|---|---|---|
| Syntax | parallel-lint | ✅ 0 errors |
| Static analysis | Psalm | ✅ errorLevel 1, 0 errors |
| Static analysis | PHPStan | ✅ max + strict-rules, 0 errors |
| Mess detection | PHPMD | ✅ 0 violations |
| Style | PHP-CS-Fixer | ✅ PSR-12, 0 findings |
| Modernization | Rector | ✅ 0 suggestions |
| Architecture | Deptrac | ✅ 0 layer violations |
| Mutations | Infection | ✅ MSI 100%, Covered MSI 100% |
| Coverage | PHPUnit | ✅ 100% of lines |

## Quality comparison with alternatives

| Metric | 🏆 CloudCastle Curl | Guzzle | Symfony HttpClient | Buzz | PHP-HTTP cURL |
|---|---|---|---|---|---|
| PHPStan | max | ➖ | max | ➖ | ➖ |
| Psalm | errorLevel 1 | ➖ | ➖ | ❌ | ❌ |
| Line coverage | 🏆 100% | ~90% | ~95% | ~85% | ~80% |
| Infection MSI | 🏆 100% | ❌ | ➖ | ❌ | ❌ |
| External dependencies | 🏆 0 | 3+ | 2+ | 1+ | 2+ |

## Network isolation in tests

Unit tests never go to the network: the `curl_*`, `curl_multi_*`,
`curl_share_*` functions as well as file operations are overridden at the namespace
level and delegated to a deterministic simulator. This yields fast, stable
and reproducible tests, including failure paths (network errors, timeouts,
response size exceeded). Integration tests run against a local
built-in PHP server.

Legend: ✅ yes/full · ➖ partial · ❌ no.

---

[🇷🇺 Русский](../ru/Testing.md) · **🇬🇧 English** · [🇩🇪 Deutsch](../de/Testing.md) · [🇫🇷 Français](../fr/Testing.md) · [🇪🇸 Español](../es/Testing.md) · [🇮🇹 Italiano](../it/Testing.md)
