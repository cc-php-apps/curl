**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Uri.md) · [🇩🇪 Deutsch](../de/Feature-Uri.md) · [🇫🇷 Français](../fr/Feature-Uri.md) · [🇪🇸 Español](../es/Feature-Uri.md) · [🇮🇹 Italiano](../it/Feature-Uri.md)

# Базовый URI, шаблоны RFC 6570 и IDN

## Зачем

Клиент API обычно ходит на один хост с разными путями и параметрами. `withBaseUri()` задаёт базу, относительные адреса разрешаются по RFC 3986; шаблоны RFC 6570 (`/users/{id}{?fields*}`) безопасно кодируют переменные, исключая ручную склейку строк. Кириллические и прочие IDN-домены автоматически переводятся в punycode.

## Как использовать

```php
use CloudCastle\Curl\Client;

$api = Client::create()->withBaseUri('https://api.example.com/v2/');

// GET https://api.example.com/v2/users/42?fields=id,name
$api->request('users/{id}{?fields}', ['id' => 42, 'fields' => ['id', 'name']])->get();

// Host is converted to punycode: https://xn--80ak6aa92e.xn--p1ai/
$api->request('https://пример.рф/')->get();
```

## Жизненный цикл

```mermaid
flowchart LR
    A[шаблон + переменные] --> B[UriTemplate::expand RFC 6570]
    B --> C{относительный?}
    C -->|да| D[resolve от базового URI RFC 3986]
    C -->|нет| E[абсолютный адрес]
    D --> F[Uri::parse: хост → punycode]
    E --> F
    F --> G[PendingRequest]
```

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Базовый URI | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | поровну: 4 |
| Шаблоны URI (RFC 6570) | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | поровну: 2 |
| IDN-домены (punycode) | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ✅ | ❌ | поровну: 4 |
| **Всего** | **3/3** | 2/3 | **3/3** | 0/3 | 0/3 | 0/3 | 2/3 | 0/3 | поровну: 2 |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Uri.md) · [🇩🇪 Deutsch](../de/Feature-Uri.md) · [🇫🇷 Français](../fr/Feature-Uri.md) · [🇪🇸 Español](../es/Feature-Uri.md) · [🇮🇹 Italiano](../it/Feature-Uri.md)
