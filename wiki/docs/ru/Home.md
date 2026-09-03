**🇷🇺 Русский** · [🇬🇧 English](../en/Home.md) · [🇩🇪 Deutsch](../de/Home.md) · [🇫🇷 Français](../fr/Home.md) · [🇪🇸 Español](../es/Home.md) · [🇮🇹 Italiano](../it/Home.md)

# CloudCastle Curl

Полнофункциональная объектная обёртка cURL для PHP 8.1+ с текучим API,
параллельным пулом, безопасностью по умолчанию, лёгким сетевым ядром на
`ext-curl` и разбором ответа в JSON/XML/YAML/NEON.

## Навигация

- [Быстрый старт](Quick-start.md)
- [Возможности](Features.md) — страница на каждую возможность
- [Сравнение с аналогами](Comparison.md) — таблицы с графой 🏆 Победитель
- [Архитектура](Architecture.md) — диаграммы жизненного цикла
- [Тестирование и качество](Testing.md)

## Установка

```bash
composer require cloud-castle/curl
```

PHP 8.1+, `ext-curl`, `ext-json` (`ext-dom`/`ext-libxml` для XML). Разбор тела
ответа — на парсерах экосистемы cloud-castle, ставятся вместе с пакетом.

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
