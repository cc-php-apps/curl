[🇷🇺 Русский](../ru/Testing.md) · [🇬🇧 English](../en/Testing.md) · [🇩🇪 Deutsch](../de/Testing.md) · [🇫🇷 Français](../fr/Testing.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Testing.md)

# Pruebas y calidad

El paquete supera un pipeline completo de comprobaciones en un orden estricto.
Cualquier fallo en cualquier paso deja el CI en rojo.

## Orden de las comprobaciones

```mermaid
flowchart LR
    A[parallel-lint] --> B[psalm]
    B --> C[phpstan]
    C --> D[phpmd]
    D --> E[php-cs-fixer]
    E --> F[rector]
    F --> G[deptrac]
    G --> H[infection: mutaciones]
    H --> I[seguridad]
    I --> J[memoria + fugas]
    J --> K[rendimiento]
    K --> L[calidad/cobertura]
```

## Cómo ejecutarlo en local

```bash
composer check          # pipeline completo: lint → análisis → estilo → arquitectura → pruebas
composer test           # solo los conjuntos de pruebas (unit + integration + security + load)
composer test:unit      # solo las pruebas unitarias
composer test:mutation  # Infection (MSI 100%)
```

## Resultados del paquete

| Comprobación | Herramienta | Resultado |
|---|---|---|
| Sintaxis | parallel-lint | ✅ 0 errores |
| Análisis estático | Psalm | ✅ errorLevel 1, 0 errores |
| Análisis estático | PHPStan | ✅ max + strict-rules, 0 errores |
| Mess detection | PHPMD | ✅ 0 infracciones |
| Estilo | PHP-CS-Fixer | ✅ PSR-12, 0 observaciones |
| Modernización | Rector | ✅ 0 sugerencias |
| Arquitectura | Deptrac | ✅ 0 infracciones de capas |
| Mutaciones | Infection | ✅ MSI 100%, Covered MSI 100% |
| Cobertura | PHPUnit | ✅ 100% de líneas |

## Comparación de calidad con alternativas

| Métrica | 🏆 CloudCastle Curl | Guzzle | Symfony HttpClient | Buzz | PHP-HTTP cURL |
|---|---|---|---|---|---|
| PHPStan | max | ➖ | max | ➖ | ➖ |
| Psalm | errorLevel 1 | ➖ | ➖ | ❌ | ❌ |
| Cobertura de líneas | 🏆 100% | ~90% | ~95% | ~85% | ~80% |
| Infection MSI | 🏆 100% | ❌ | ➖ | ❌ | ❌ |
| Dependencias externas | 🏆 0 | 3+ | 2+ | 1+ | 2+ |

## Aislamiento de la red en las pruebas

Las pruebas unitarias no salen a la red: las funciones `curl_*`, `curl_multi_*`,
`curl_share_*`, así como las operaciones con archivos, se sustituyen a nivel de
espacio de nombres y se delegan en un simulador determinista. Esto proporciona
pruebas rápidas, estables y reproducibles, incluidos los caminos de fallo (errores
de red, tiempos de espera agotados, superación del tamaño de respuesta). Las
pruebas de integración se ejecutan contra el servidor integrado local de PHP.

Leyenda: ✅ disponible/completo · ➖ parcial · ❌ no disponible.

---

[🇷🇺 Русский](../ru/Testing.md) · [🇬🇧 English](../en/Testing.md) · [🇩🇪 Deutsch](../de/Testing.md) · [🇫🇷 Français](../fr/Testing.md) · **🇪🇸 Español** · [🇮🇹 Italiano](../it/Testing.md)
