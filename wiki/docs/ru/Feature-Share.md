**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Share.md) · [🇩🇪 Deutsch](../de/Feature-Share.md) · [🇫🇷 Français](../fr/Feature-Share.md) · [🇪🇸 Español](../es/Feature-Share.md) · [🇮🇹 Italiano](../it/Feature-Share.md)

# Разделяемый дескриптор (`curl_share`)

`ShareHandle` оборачивает `curl_share_init` и позволяет нескольким запросам
переиспользовать общий кэш: резолв DNS, TLS-сессии, cookie и (где поддерживается)
пул соединений. Это заметно ускоряет серии запросов к одному хосту — не нужно
повторно резолвить имя и заново устанавливать TLS.

Клиент по умолчанию (`Client::create()`) уже делит DNS, TLS-сессии и
соединения — в том числе между пачками параллельного пула: повторная пачка к
тем же хостам не открывает соединения заново. Свой `ShareHandle` нужен, чтобы
изменить набор разделяемых данных или разделить их между разными клиентами.

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\ShareHandle;

$share = new ShareHandle(
    shareDns: true,
    shareSsl: true,
    shareCookies: false,
    shareConnections: true,
);

foreach ($paths as $path) {
    Curl::request('https://api.example.com' . $path)
        ->withShare($share)
        ->get();
}

$share->close();  // освободить ресурс, когда серия завершена
```

## Жизненный цикл

```mermaid
flowchart TD
    A[new ShareHandle: выбрать что делить] --> B[withShare на каждом запросе]
    B --> C[запрос 1: резолв DNS + TLS-хендшейк]
    C --> D[кэш DNS/TLS сохранён в share]
    D --> E[запрос 2..N: переиспользуют кэш]
    E --> F[close: освободить curl_share]
```

## Когда применять

- Много запросов к одному или нескольким постоянным хостам.
- Нужен общий cookie-контекст между запросами (`shareCookies: true`).
- Важна минимизация задержек на повторных TLS-хендшейках.

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| curl_share: общий DNS/TLS/соединения | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | поровну: 2 |
| Фиксация DNS (resolve) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | поровну: 2 |
| Выбор IPv4/IPv6 | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | поровну: 2 |
| Привязка к сетевому интерфейсу | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | поровну: 2 |
| **Всего** | **4/4** | 1/4 | 3/4 | 0/4 | 0/4 | 0/4 | 0/4 | 4/4 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Share.md) · [🇩🇪 Deutsch](../de/Feature-Share.md) · [🇫🇷 Français](../fr/Feature-Share.md) · [🇪🇸 Español](../es/Feature-Share.md) · [🇮🇹 Italiano](../it/Feature-Share.md)
