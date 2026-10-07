**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Server-push.md) · [🇩🇪 Deutsch](../de/Feature-Server-push.md) · [🇫🇷 Français](../fr/Feature-Server-push.md) · [🇪🇸 Español](../es/Feature-Server-push.md) · [🇮🇹 Italiano](../it/Feature-Server-push.md)

# HTTP/2 server push

## Зачем

Сервер HTTP/2 может заранее протолкнуть ресурсы, связанные с запросом (стили к странице, связанные сущности API), экономя круговые задержки. `Pool::acceptServerPush()` включает мультиплексирование и приём push: каждый принятый ресурс возвращается отдельным результатом с ключом `push:<URL>`. Push с чужого источника (другие схема, хост или порт) отклоняется всегда, остальное решает ваш фильтр.

## Как использовать

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\HttpVersion;

$client = Client::create();
$pool = $client->pool()->acceptServerPush(
    static fn (string $url, array $headers): bool => str_ends_with(parse_url($url, PHP_URL_PATH), '.css'),
);
$pool->addRequest($client->request('https://example.com/')->withHttpVersion(HttpVersion::Http2)->build());

foreach ($pool->send() as $key => $result) {
    echo $key, ' → ', $result->responseOrThrow()->status(), PHP_EOL; // 0 → 200, push:https://example.com/app.css → 200
}
```

## Жизненный цикл

```mermaid
sequenceDiagram
    participant P as Pool
    participant S as HTTP/2 сервер
    P->>S: GET / (мультиплексирование)
    S-->>P: PUSH_PROMISE :path /app.css
    P->>P: тот же источник? фильтр?
    alt принят
        P-->>S: CURL_PUSH_OK
        S-->>P: поток /app.css
        P->>P: результат push:https://example.com/app.css
    else отклонён
        P-->>S: CURL_PUSH_DENY
    end
    S-->>P: ответ на GET /
```

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| HTTP/2 server push | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | поровну: 3 |
| HTTP/2 | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | поровну: 6 |
| **Всего** | **2/2** | 1/2 | **2/2** | **2/2** | 1/2 | 1/2 | 0/2 | 1/2 | поровну: 3 |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Server-push.md) · [🇩🇪 Deutsch](../de/Feature-Server-push.md) · [🇫🇷 Français](../fr/Feature-Server-push.md) · [🇪🇸 Español](../es/Feature-Server-push.md) · [🇮🇹 Italiano](../it/Feature-Server-push.md)
