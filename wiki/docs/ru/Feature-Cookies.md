**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Cookies.md) · [🇩🇪 Deutsch](../de/Feature-Cookies.md) · [🇫🇷 Français](../fr/Feature-Cookies.md) · [🇪🇸 Español](../es/Feature-Cookies.md) · [🇮🇹 Italiano](../it/Feature-Cookies.md)

# Cookie (RFC 6265)

`CookieJar` разбирает заголовки `Set-Cookie`, хранит cookie с учётом домена,
пути, срока жизни, флагов `Secure`/`HttpOnly` и автоматически подставляет
подходящие cookie в исходящие запросы. Подключается к клиенту как middleware.

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Cookie\CookieJar;

$jar = new CookieJar();
$client = Client::create()->withCookieJar($jar);

// После логина сервер выставит cookie — они сохранятся в $jar…
$client->request('https://example.com/login')
    ->withForm(['user' => 'ада', 'pass' => '…'])
    ->post();

// …и автоматически уйдут со следующим запросом того же домена.
$client->request('https://example.com/account')->get();
```

## Персистентность

```php
$jar->saveTo('/var/data/cookies.json');   // сохранить между запусками
$jar->loadFrom('/var/data/cookies.json'); // восстановить

$jar->clearSession();  // удалить только сессионные cookie
$jar->clear();         // очистить хранилище
```

## Жизненный цикл

```mermaid
flowchart TD
    A[ответ с Set-Cookie] --> B[CookieJar: разбор и валидация]
    B --> C{домен/путь/срок корректны?}
    C -->|нет| D[отбросить cookie]
    C -->|да| E[сохранить в хранилище]
    E --> F[следующий запрос]
    F --> G[подобрать cookie по домену/пути/Secure]
    G --> H[добавить заголовок Cookie]
    H --> I[отправка]
```

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Хранилище cookie (RFC 6265) | ✅ | ✅ | ❌ | ✅ | ❌ | ✅ | ✅ | ✅ | поровну: 5 |
| Сохранение cookie в файл | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | поровну: 3 |
| Формат cookies.txt (Netscape) | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ✅ | поровну: 2 |
| **Всего** | **3/3** | 2/3 | 0/3 | 1/3 | 0/3 | **3/3** | 1/3 | 3/3 | поровну: 2 |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Cookies.md) · [🇩🇪 Deutsch](../de/Feature-Cookies.md) · [🇫🇷 Français](../fr/Feature-Cookies.md) · [🇪🇸 Español](../es/Feature-Cookies.md) · [🇮🇹 Italiano](../it/Feature-Cookies.md)
