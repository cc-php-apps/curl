**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Ssrf.md) · [🇩🇪 Deutsch](../de/Feature-Ssrf.md) · [🇫🇷 Français](../fr/Feature-Ssrf.md) · [🇪🇸 Español](../es/Feature-Ssrf.md) · [🇮🇹 Italiano](../it/Feature-Ssrf.md)

# Защита от SSRF

SSRF (Server-Side Request Forgery) — класс атак, при котором злоумышленник
заставляет сервер обратиться к внутреннему адресу (метаданные облака, БД,
админки). Защита включена **по умолчанию**: адрес каждого запроса и каждого
[перенаправления](Feature-Redirects.md) проверяется до выхода в сеть.

Блокируются:

- небезопасные схемы (разрешены только `http`/`https`);
- приватные и служебные диапазоны IP (loopback, RFC 1918, link-local,
  `169.254.0.0/16`, IPv6 ULA и т.п.).

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\Exception\SsrfException;

try {
    Curl::request('http://169.254.169.254/latest/meta-data/')->get();
} catch (SsrfException $e) {
    // запрос заблокирован до отправки
}
```

Если обращение к приватной сети действительно нужно (внутренний сервис) —
явно разрешите это для конкретного запроса:

```php
Curl::request('http://10.0.0.5/health')
    ->withPrivateNetwork()   // осознанное исключение
    ->get();
```

Полностью снять защиту (не рекомендуется) — `withoutSsrfProtection()`.

## Жизненный цикл проверки

```mermaid
flowchart TD
    A[адрес запроса или редиректа] --> B{схема http/https?}
    B -->|нет| X[SsrfException]
    B -->|да| C[резолв имени в IP]
    C --> D{IP в приватном диапазоне?}
    D -->|да| E{withPrivateNetwork?}
    E -->|нет| X
    E -->|да| F[пропустить]
    D -->|нет| F
    F --> G[выполнить обмен]
```

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Защита от SSRF | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | поровну: 2 |
| Фиксация DNS (resolve) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | поровну: 2 |
| **Всего** | **2/2** | 0/2 | **2/2** | 0/2 | 0/2 | 0/2 | 0/2 | 1/2 | поровну: 2 |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Ssrf.md) · [🇩🇪 Deutsch](../de/Feature-Ssrf.md) · [🇫🇷 Français](../fr/Feature-Ssrf.md) · [🇪🇸 Español](../es/Feature-Ssrf.md) · [🇮🇹 Italiano](../it/Feature-Ssrf.md)
