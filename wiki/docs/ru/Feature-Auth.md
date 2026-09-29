**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Auth.md) · [🇩🇪 Deutsch](../de/Feature-Auth.md) · [🇫🇷 Français](../fr/Feature-Auth.md) · [🇪🇸 Español](../es/Feature-Auth.md) · [🇮🇹 Italiano](../it/Feature-Auth.md)

# Аутентификация

## Зачем

Разные API требуют разные схемы: Basic, Bearer, Digest (RFC 7616), NTLM и WS-Security UsernameToken (WSSE). Все они доступны единообразно; учётные данные автоматически снимаются при перенаправлении на другой хост и маскируются в ошибках, логах и экспорте в команду `curl`.

## Как использовать

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Middleware\WsseAuthMiddleware;

$client = Client::create();

$client->request('https://api.example.com/')->withBasicAuth('user', 'secret')->get();
$client->request('https://api.example.com/')->withBearerToken('token')->get();
$client->request('https://api.example.com/')->withDigestAuth('user', 'secret')->get();
$client->request('https://intranet.example.com/')->withNtlmAuth('DOMAIN\\user', 'secret')->get();

$soap = Client::create(null, new WsseAuthMiddleware('user', 'secret'));
```

## Жизненный цикл

```mermaid
flowchart TD
    A[схема аутентификации] --> B{тип}
    B -->|Basic/Digest/NTLM| C[CURLOPT_HTTPAUTH + USERPWD]
    B -->|Bearer| D[заголовок Authorization]
    B -->|WSSE| E[X-WSSE: nonce + время + SHA-1 digest]
    C --> F[обмен]
    D --> F
    E --> F
    F --> G{редирект на другой хост?}
    G -->|да| H[учётные данные сняты]
    G -->|нет| I[сохранены]
```

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Basic-аутентификация | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | поровну: 6 |
| Bearer-токен | ✅ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | поровну: 3 |
| Digest-аутентификация | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ❌ | ✅ | поровну: 4 |
| NTLM-аутентификация | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | поровну: 3 |
| WSSE-аутентификация | ✅ | ❌ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | поровну: 2 |
| **Всего** | **5/5** | 3/5 | 3/5 | 4/5 | 0/5 | 2/5 | 1/5 | 3/5 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Auth.md) · [🇩🇪 Deutsch](../de/Feature-Auth.md) · [🇫🇷 Français](../fr/Feature-Auth.md) · [🇪🇸 Español](../es/Feature-Auth.md) · [🇮🇹 Italiano](../it/Feature-Auth.md)
