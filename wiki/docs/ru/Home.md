**🇷🇺 Русский** · [🇬🇧 English](../en/Home.md) · [🇩🇪 Deutsch](../de/Home.md) · [🇫🇷 Français](../fr/Home.md) · [🇪🇸 Español](../es/Home.md) · [🇮🇹 Italiano](../it/Home.md)

# CloudCastle Curl

Самый полнофункциональный HTTP-клиент для PHP 8.1+ на базе cURL: текучий API
и PSR-18, промисы, параллельный пул с неблокирующим `tick()` для event loop,
HTTP/2 server push, кэш, rate limit, SSE, HAR, защита от SSRF на каждом хопе и
разбор ответа в JSON/XML/YAML/NEON.

## Навигация

- [Быстрый старт](Quick-start.md)
- [Возможности](Features.md) — страница на каждую возможность
- [Сравнение с аналогами](Comparison.md) — таблицы с графой 🏆 Победитель
- [Архитектура](Architecture.md) — диаграммы жизненного цикла
- [Тестирование и качество](Testing.md)

## Жизненный цикл проекта

```mermaid
flowchart LR
    A[Ветка и коммит] --> B[Локальная цепочка: lint, psalm, phpstan, phpmd, phpcs, rector, deptrac]
    B --> C[Тесты, мутации 100%, утечки, производительность]
    C --> D[Pull request на GitVerse]
    D --> E[CI: PHP 8.1–8.5, качество, безопасность]
    E --> F[Коммит на слияние в main]
    F --> G[Сравнение с аналогами: таблицы README и wiki]
    F --> H[Тег SemVer и релиз]
    H --> I[Packagist: автообновление]
    H --> J[GitVerse Pages: документация]
```

## Установка

```bash
composer require cloud-castle/curl
```

PHP 8.1+, `ext-curl`, `ext-json`, `ext-mbstring` (`ext-dom`/`ext-libxml` для
XML). Зависимости — только пакеты cloud-castle и интерфейсы PSR.

## Пример

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://api.example.com/users')
    ->withBearerToken('token')
    ->withRetries(3)
    ->get();

$users = $response->json();
```

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Home.md) · [🇩🇪 Deutsch](../de/Home.md) · [🇫🇷 Français](../fr/Home.md) · [🇪🇸 Español](../es/Home.md) · [🇮🇹 Italiano](../it/Home.md)
