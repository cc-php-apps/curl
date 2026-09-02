**🇷🇺 Русский** · [🇬🇧 English](../en/Testing.md) · [🇩🇪 Deutsch](../de/Testing.md) · [🇫🇷 Français](../fr/Testing.md) · [🇪🇸 Español](../es/Testing.md) · [🇮🇹 Italiano](../it/Testing.md)

# Тестирование и качество

Пакет проходит полный конвейер проверок в строгом порядке. Любой сбой на любом
шаге — красный CI.

## Порядок проверок

```mermaid
flowchart LR
    A[parallel-lint] --> B[psalm]
    B --> C[phpstan]
    C --> D[phpmd]
    D --> E[php-cs-fixer]
    E --> F[rector]
    F --> G[deptrac]
    G --> H[infection: мутации]
    H --> I[безопасность]
    I --> J[память + утечки]
    J --> K[производительность]
    K --> L[качество/покрытие]
```

## Как запустить локально

```bash
composer check          # весь конвейер: линт → анализ → стиль → архитектура → тесты
composer test           # только наборы тестов (unit + integration + security + load)
composer test:unit      # только модульные тесты
composer test:mutation  # Infection (MSI 100%)
```

## Результаты пакета

| Проверка | Инструмент | Результат |
|---|---|---|
| Синтаксис | parallel-lint | ✅ 0 ошибок |
| Статический анализ | Psalm | ✅ errorLevel 1, 0 ошибок |
| Статический анализ | PHPStan | ✅ max + strict-rules, 0 ошибок |
| Mess detection | PHPMD | ✅ 0 нарушений |
| Стиль | PHP-CS-Fixer | ✅ PSR-12, 0 замечаний |
| Модернизация | Rector | ✅ 0 предложений |
| Архитектура | Deptrac | ✅ 0 нарушений слоёв |
| Мутации | Infection | ✅ MSI 100%, Covered MSI 100% |
| Покрытие | PHPUnit | ✅ 100% строк |

## Сравнение качества с аналогами

| Метрика | 🏆 CloudCastle Curl | Guzzle | Symfony HttpClient | Buzz | PHP-HTTP cURL |
|---|---|---|---|---|---|
| PHPStan | max | ➖ | max | ➖ | ➖ |
| Psalm | errorLevel 1 | ➖ | ➖ | ❌ | ❌ |
| Покрытие строк | 🏆 100% | ~90% | ~95% | ~85% | ~80% |
| Infection MSI | 🏆 100% | ❌ | ➖ | ❌ | ❌ |
| Внешние зависимости | 🏆 0 | 3+ | 2+ | 1+ | 2+ |

## Изоляция от сети в тестах

Модульные тесты не выходят в сеть: функции `curl_*`, `curl_multi_*`,
`curl_share_*`, а также файловые операции подменяются на уровне пространства
имён и делегируются детерминированному симулятору. Это даёт быстрые, стабильные
и воспроизводимые тесты, включая пути отказа (сетевые ошибки, таймауты,
превышение размера ответа). Интеграционные тесты работают против локального
встроенного сервера PHP.

Легенда: ✅ есть/полноценно · ➖ частично · ❌ нет.

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Testing.md) · [🇩🇪 Deutsch](../de/Testing.md) · [🇫🇷 Français](../fr/Testing.md) · [🇪🇸 Español](../es/Testing.md) · [🇮🇹 Italiano](../it/Testing.md)
