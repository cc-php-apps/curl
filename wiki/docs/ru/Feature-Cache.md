**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Cache.md) · [🇩🇪 Deutsch](../de/Feature-Cache.md) · [🇫🇷 Français](../fr/Feature-Cache.md) · [🇪🇸 Español](../es/Feature-Cache.md) · [🇮🇹 Italiano](../it/Feature-Cache.md)

# HTTP-кэш (RFC 9111)

## Зачем

Повторные запросы к неизменным ресурсам тратят сеть и квоты API. `CacheMiddleware` кэширует ответы GET/HEAD в любом PSR-16 хранилище по правилам RFC 9111: учитывает `Cache-Control` (`max-age`, `no-store`, `private`), `Expires`, и перепроверяет устаревшие записи условными запросами `ETag`/`Last-Modified` — ответ `304` обновляет запись без повторной передачи тела.

## Как использовать

```php
use CloudCastle\Cache\SimpleCache;
use CloudCastle\Cache\Store\ArrayStore;
use CloudCastle\Clock\SystemClock;
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\CacheMiddleware;

$cache = new SimpleCache(new ArrayStore(SystemClock::system())); // any PSR-16 implementation
$client = Client::create(null, new CacheMiddleware($cache, defaultTtl: 60));

$client->request('https://api.example.com/catalog')->get(); // network
$client->request('https://api.example.com/catalog')->get(); // from cache
```

## Жизненный цикл

```mermaid
flowchart TD
    A[GET/HEAD] --> B{есть запись?}
    B -->|нет| C[сеть]
    B -->|свежая| D[ответ из кэша]
    B -->|устарела| E[условный запрос If-None-Match / If-Modified-Since]
    E -->|304| F[обновить срок, вернуть запись]
    E -->|200| G[заменить запись]
    C --> H{Cache-Control разрешает?}
    G --> H
    H -->|да| I[сохранить в PSR-16]
    H -->|no-store| J[не сохранять]
```

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP-кэш (RFC 9111) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | поровну: 2 |
| **Всего** | **1/1** | 0/1 | **1/1** | 0/1 | 0/1 | 0/1 | 0/1 | 0/1 | поровну: 2 |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Cache.md) · [🇩🇪 Deutsch](../de/Feature-Cache.md) · [🇫🇷 Français](../fr/Feature-Cache.md) · [🇪🇸 Español](../es/Feature-Cache.md) · [🇮🇹 Italiano](../it/Feature-Cache.md)
