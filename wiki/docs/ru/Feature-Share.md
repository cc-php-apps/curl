**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Share.md) · [🇩🇪 Deutsch](../de/Feature-Share.md) · [🇫🇷 Français](../fr/Feature-Share.md) · [🇪🇸 Español](../es/Feature-Share.md) · [🇮🇹 Italiano](../it/Feature-Share.md)

# Разделяемый дескриптор (`curl_share`)

`ShareHandle` оборачивает `curl_share_init` и позволяет нескольким запросам
переиспользовать общий кэш: резолв DNS, TLS-сессии, cookie и (где поддерживается)
пул соединений. Это заметно ускоряет серии запросов к одному хосту — не нужно
повторно резолвить имя и заново устанавливать TLS.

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

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Share.md) · [🇩🇪 Deutsch](../de/Feature-Share.md) · [🇫🇷 Français](../fr/Feature-Share.md) · [🇪🇸 Español](../es/Feature-Share.md) · [🇮🇹 Italiano](../it/Feature-Share.md)
