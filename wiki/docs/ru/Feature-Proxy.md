**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Proxy.md) · [🇩🇪 Deutsch](../de/Feature-Proxy.md) · [🇫🇷 Français](../fr/Feature-Proxy.md) · [🇪🇸 Español](../es/Feature-Proxy.md) · [🇮🇹 Italiano](../it/Feature-Proxy.md)

# Прокси и ротация

## Зачем

Корпоративные сети, геораспределённый сбор данных и обход лимитов требуют прокси. Поддерживаются HTTP- и SOCKS5-прокси с аутентификацией и списком исключений `no_proxy`. `ProxyRotationMiddleware` распределяет запросы по пулу прокси по кругу и при сетевом сбое автоматически переключается на следующий.

## Как использовать

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\ProxyRotationMiddleware;
use CloudCastle\Curl\Proxy;

$client = Client::create(null, new ProxyRotationMiddleware([
    new Proxy('http://proxy-1.example.com:3128', noProxy: 'localhost,.internal'),
    Proxy::socks5('socks5h://proxy-2.example.com:1080', 'user', 'secret'),
]));

$client->request('https://example.org/')->get(); // proxy-1, on failure → proxy-2
```

## Жизненный цикл

```mermaid
flowchart LR
    A[Request] --> B[следующий прокси по кругу]
    B --> C[обмен через прокси]
    C -->|ответ| D[Response]
    C -->|сетевой сбой и failover| E{остались прокси?}
    E -->|да| B
    E -->|нет| F[NetworkException]
```

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP-прокси | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | поровну: 6 |
| SOCKS-прокси | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ❌ | ✅ | поровну: 4 |
| Исключения из прокси (no_proxy) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | поровну: 3 |
| Ротация прокси | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | поровну: 2 |
| **Всего** | **4/4** | 3/4 | 3/4 | 1/4 | 0/4 | 3/4 | 1/4 | 3/4 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Proxy.md) · [🇩🇪 Deutsch](../de/Feature-Proxy.md) · [🇫🇷 Français](../fr/Feature-Proxy.md) · [🇪🇸 Español](../es/Feature-Proxy.md) · [🇮🇹 Italiano](../it/Feature-Proxy.md)
