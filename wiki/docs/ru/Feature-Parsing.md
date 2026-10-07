**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Parsing.md) · [🇩🇪 Deutsch](../de/Feature-Parsing.md) · [🇫🇷 Français](../fr/Feature-Parsing.md) · [🇪🇸 Español](../es/Feature-Parsing.md) · [🇮🇹 Italiano](../it/Feature-Parsing.md)

# Разбор тела ответа

Тело ответа можно получить как строку или разобрать в структуру данных: JSON,
XML, YAML или NEON. Разбор выполняется библиотеками экосистемы
[cloud-castle/parser-*](#зависимости) — с явными исключениями вместо тихого
`null` и защитой от небезопасного ввода (например, XXE в XML).

## Строка тела

Приведение ответа к строке возвращает сырое тело — то же, что `body()`:

```php
use CloudCastle\Curl\Curl;

$response = Curl::request('https://api.example.com/data')->get();

echo $response;          // сырое тело (Response реализует Stringable)
echo $response->body();  // то же самое
```

## Явный разбор

Когда формат известен заранее, вызывайте метод формата напрямую:

```php
$data = $response->json();       // массив
$object = $response->json(false); // stdClass вместо массива
$tree = $response->xml();        // дерево элементов как массив
$config = $response->yaml();     // отображение/список/скаляр
$config = $response->neon();     // отображение/список/скаляр
```

| Метод | Формат | Возвращает |
|---|---|---|
| `json()` | JSON | массив (или `stdClass` при `json(false)`) |
| `xml()` | XML | массив дерева элементов |
| `yaml()` | YAML | массив, список или скаляр |
| `neon()` | NEON | массив, список или скаляр |

## Автоопределение формата

`parsed()` сам определяет формат тела и разбирает его. Формат берётся из
заголовка `Content-Type` и подтверждается по содержимому. Если формат не
относится к JSON/XML/YAML/NEON, возвращается **сырая строка** — тело не
разбирается.

```php
$response = Curl::request('https://api.example.com/resource')->get();

$result = $response->parsed();
// application/json  → массив
// application/xml   → массив дерева
// application/yaml  → массив/скаляр
// application/neon  → массив/скаляр
// иное              → строка (тело как есть)
```

Определение по содержимому осторожное: по структуре надёжно распознаются только
JSON (`{`/`[`) и XML (`<`); YAML и NEON определяются лишь по `Content-Type`, так
как их синтаксис слишком всеяден для угадывания.

## Ошибки и неоднозначность

- Если тело не соответствует формату (`xml()` над не-XML и т. п.), выбрасывается
  `ResponseFormatException` (для `json()` — `JsonException`).
- Если заголовок `Content-Type` и содержимое указывают на **разные** форматы
  (например, `application/json` при теле `<root/>`), `parsed()` считает разбор
  неоднозначным и выбрасывает `ResponseFormatException` — вместо того чтобы
  молча выбрать один из вариантов.

```php
use CloudCastle\Curl\Exception\ResponseFormatException;

try {
    $data = $response->parsed();
} catch (ResponseFormatException $e) {
    // формат неоднозначен или тело не разобралось
}
```

## Зависимости

Разбор опирается на библиотеки экосистемы cloud-castle (устанавливаются вместе с
пакетом):

- [`cloud-castle/parser-json`](https://gitverse.ru/cloud-castle/parser-json)
- [`cloud-castle/parser-xml`](https://gitverse.ru/cloud-castle/parser-xml) (требует `ext-dom`, `ext-libxml`)
- [`cloud-castle/parser-yaml`](https://gitverse.ru/cloud-castle/parser-yaml)
- [`cloud-castle/parser-neon`](https://gitverse.ru/cloud-castle/parser-neon)

## Жизненный цикл

```mermaid
flowchart TD
    A["parsed()"] --> B[формат по Content-Type]
    A --> C[формат по содержимому]
    B --> D{согласование}
    C --> D
    D -->|противоречат| E[ResponseFormatException]
    D -->|формат не распознан| F[сырая строка тела]
    D -->|json/xml/yaml/neon| G[разбор парсером]
    G -->|ошибка разбора| E
    G -->|успех| H[массив / скаляр / stdClass]
```

## Сравнение с аналогами

<!-- FEATURE-COMPARISON:START -->

_Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически._

| Возможность | CloudCastle | Guzzle | Symfony | Buzz | php-http | php-curl-class | Requests | ext-curl¹ | 🏆 Победитель |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|---|
| Разбор JSON-ответа | ✅ | ❌ | ✅ | ❌ | ❌ | ✅ | ✅ | ❌ | поровну: 4 |
| Разбор XML-ответа | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | поровну: 2 |
| Разбор YAML/NEON-ответа | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | **CloudCastle** |
| Распаковка gzip/deflate/br | ✅ | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ✅ | поровну: 5 |
| **Всего** | **4/4** | 1/4 | 2/4 | 0/4 | 0/4 | 3/4 | 2/4 | 1/4 | 🏆 **CloudCastle** |

<!-- FEATURE-COMPARISON:END -->

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Parsing.md) · [🇩🇪 Deutsch](../de/Feature-Parsing.md) · [🇫🇷 Français](../fr/Feature-Parsing.md) · [🇪🇸 Español](../es/Feature-Parsing.md) · [🇮🇹 Italiano](../it/Feature-Parsing.md)
