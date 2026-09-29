**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Redirects.md) · [🇩🇪 Deutsch](../de/Feature-Redirects.md) · [🇫🇷 Français](../fr/Feature-Redirects.md) · [🇪🇸 Español](../es/Feature-Redirects.md) · [🇮🇹 Italiano](../it/Feature-Redirects.md)

# Перенаправления

Перенаправления обрабатываются вручную — по одному хопу — вместо
`CURLOPT_FOLLOWLOCATION`. Это даёт контроль и безопасность: **перед каждым**
переходом заново выполняется [проверка SSRF](Feature-Ssrf.md), а при смене хоста
снимаются чувствительные заголовки (`Authorization`, cookie), чтобы учётные
данные не утекли на чужой домен.

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://example.com/legacy')
    ->withRedirects(5)   // максимум 5 хопов
    ->get();

echo $response->effectiveUrl();   // итоговый адрес после переходов
```

Отключить переходы полностью — `withoutRedirects()`.

## Жизненный цикл

```mermaid
flowchart TD
    A[запрос] --> B[выполнить обмен]
    B --> C{ответ 3xx и есть Location?}
    C -->|нет| D[вернуть Response]
    C -->|да| E{лимит хопов не исчерпан?}
    E -->|нет| D
    E -->|да| F[построить адрес перехода]
    F --> G[повторная проверка SSRF]
    G --> H{смена хоста?}
    H -->|да| I[снять Authorization и cookie]
    H -->|нет| J[сохранить заголовки]
    I --> B
    J --> B
```

## Почему не CURLOPT_FOLLOWLOCATION

Встроенное следование cURL не перепроверяет цель на SSRF и может отправить
заголовки авторизации на новый хост. Ручные хопы закрывают оба риска.

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Перенаправления | ✅ | ✅ | ✅ | ✅ | ❌ | ✅ | ✅ | ✅ | поровну: 6 |
| История перенаправлений | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | поровну: 3 |
| **Всего** | **2/2** | **2/2** | 1/2 | 1/2 | 0/2 | 1/2 | **2/2** | 1/2 | поровну: 3 |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Redirects.md) · [🇩🇪 Deutsch](../de/Feature-Redirects.md) · [🇫🇷 Français](../fr/Feature-Redirects.md) · [🇪🇸 Español](../es/Feature-Redirects.md) · [🇮🇹 Italiano](../it/Feature-Redirects.md)
