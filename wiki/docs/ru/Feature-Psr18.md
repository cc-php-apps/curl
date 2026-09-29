**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Psr18.md) · [🇩🇪 Deutsch](../de/Feature-Psr18.md) · [🇫🇷 Français](../fr/Feature-Psr18.md) · [🇪🇸 Español](../es/Feature-Psr18.md) · [🇮🇹 Italiano](../it/Feature-Psr18.md)

# PSR-18 клиент

## Зачем

Многие SDK и фреймворки принимают любой `Psr\Http\Client\ClientInterface`. Адаптер `Psr18Client` подключает весь конвейер пакета (ретраи, редиректы, SSRF-защиту, маскирование секретов) к такому коду без переписывания: запрос PSR-7 превращается во внутренний, ответ — обратно в PSR-7 через ваши фабрики PSR-17. Сетевые сбои выбрасываются как `NetworkExceptionInterface`, ошибки запроса — как `RequestExceptionInterface`.

## Как использовать

```php
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Psr18\Psr18Client;

// Factories are discovered automatically (nyholm, guzzle, laminas, slim, httpsoft)…
$psr18 = Psr18Client::discover(Client::create());

// …or passed explicitly.
$psr18 = new Psr18Client(Client::create(), $responseFactory, $streamFactory);

$response = $psr18->sendRequest($requestFactory->createRequest('GET', 'https://api.example.com/'));
```

## Жизненный цикл

```mermaid
flowchart LR
    A[RequestInterface PSR-7] --> B[Psr18Client: во внутренний Request]
    B --> C[конвейер Client: ретраи, редиректы, SSRF]
    C -->|ответ| D[ResponseFactory + StreamFactory]
    D --> E[ResponseInterface PSR-7]
    C -->|сетевой сбой| F[NetworkError]
    C -->|ошибка запроса| G[RequestError]
```

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Клиент PSR-18 | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | поровну: 5 |
| Промисы / асинхронный API | ✅ | ✅ | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | поровну: 4 |
| **Всего** | **2/2** | **2/2** | **2/2** | 1/2 | **2/2** | 0/2 | 0/2 | 0/2 | поровну: 4 |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Psr18.md) · [🇩🇪 Deutsch](../de/Feature-Psr18.md) · [🇫🇷 Français](../fr/Feature-Psr18.md) · [🇪🇸 Español](../es/Feature-Psr18.md) · [🇮🇹 Italiano](../it/Feature-Psr18.md)
