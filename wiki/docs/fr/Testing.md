[🇷🇺 Русский](../ru/Testing.md) · [🇬🇧 English](../en/Testing.md) · [🇩🇪 Deutsch](../de/Testing.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Testing.md) · [🇮🇹 Italiano](../it/Testing.md)

# Tests et qualité

Le paquet passe un pipeline complet de vérifications dans un ordre strict. Tout échec à n'importe quelle
étape rend la CI rouge.

## Ordre des vérifications

```mermaid
flowchart LR
    A[parallel-lint] --> B[psalm]
    B --> C[phpstan]
    C --> D[phpmd]
    D --> E[php-cs-fixer]
    E --> F[rector]
    F --> G[deptrac]
    G --> H[infection : mutations]
    H --> I[sécurité]
    I --> J[mémoire + fuites]
    J --> K[performances]
    K --> L[qualité/couverture]
```

## Exécution en local

```bash
composer check          # tout le pipeline : lint → analyse → style → architecture → tests
composer test           # uniquement les suites de tests (unit + integration + security + load)
composer test:unit      # uniquement les tests unitaires
composer test:mutation  # Infection (MSI 100%)
```

## Résultats du paquet

| Vérification | Outil | Résultat |
|---|---|---|
| Syntaxe | parallel-lint | ✅ 0 erreur |
| Analyse statique | Psalm | ✅ errorLevel 1, 0 erreur |
| Analyse statique | PHPStan | ✅ max + strict-rules, 0 erreur |
| Mess detection | PHPMD | ✅ 0 violation |
| Style | PHP-CS-Fixer | ✅ PSR-12, 0 remarque |
| Modernisation | Rector | ✅ 0 suggestion |
| Architecture | Deptrac | ✅ 0 violation de couches |
| Mutations | Infection | ✅ MSI 100 %, Covered MSI 100 % |
| Couverture | PHPUnit | ✅ 100 % des lignes |

## Comparaison de la qualité avec les alternatives

| Métrique | 🏆 CloudCastle Curl | Guzzle | Symfony HttpClient | Buzz | PHP-HTTP cURL |
|---|---|---|---|---|---|
| PHPStan | max | ➖ | max | ➖ | ➖ |
| Psalm | errorLevel 1 | ➖ | ➖ | ❌ | ❌ |
| Couverture des lignes | 🏆 100% | ~90% | ~95% | ~85% | ~80% |
| Infection MSI | 🏆 100% | ❌ | ➖ | ❌ | ❌ |
| Dépendances externes | 🏆 0 | 3+ | 2+ | 1+ | 2+ |

## Isolation du réseau dans les tests

Les tests unitaires n'accèdent pas au réseau : les fonctions `curl_*`, `curl_multi_*`,
`curl_share_*`, ainsi que les opérations sur les fichiers, sont substituées au niveau de l'espace
de noms et déléguées à un simulateur déterministe. Cela donne des tests rapides, stables
et reproductibles, y compris pour les chemins d'échec (erreurs réseau, délais dépassés,
dépassement de la taille de réponse). Les tests d'intégration s'exécutent contre le serveur
intégré local de PHP.

Légende : ✅ présent/complet · ➖ partiel · ❌ absent.

---

[🇷🇺 Русский](../ru/Testing.md) · [🇬🇧 English](../en/Testing.md) · [🇩🇪 Deutsch](../de/Testing.md) · **🇫🇷 Français** · [🇪🇸 Español](../es/Testing.md) · [🇮🇹 Italiano](../it/Testing.md)
