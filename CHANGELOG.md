**🇷🇺 Русский** · [🇬🇧 English](docs/en/CHANGELOG.md) · [🇩🇪 Deutsch](docs/de/CHANGELOG.md) · [🇫🇷 Français](docs/fr/CHANGELOG.md) · [🇪🇸 Español](docs/es/CHANGELOG.md) · [🇮🇹 Italiano](docs/it/CHANGELOG.md)

<p align="center">
  <img src="assets/banner.svg" alt="CloudCastle Curl" width="100%">
</p>

# История изменений

Формат — [Keep a Changelog](https://keepachangelog.com/ru/1.1.0/),
версионирование — [SemVer](https://semver.org/lang/ru/).

## [Unreleased]

## [1.2.0] - 2026-09-03

### Изменено

- Производительность: cURL-дескриптор переиспользуется между обменами (keep-alive
  соединений) вместе с `CURLOPT_TCP_KEEPALIVE` — повторные запросы к тому же хосту
  не выполняют новое TCP/TLS-рукопожатие. Опции безопасности выставляются заново
  на каждом обмене, поэтому защита не ослабевает.
- Защита от SSRF разрешает имя один раз и фиксирует проверенный IP-адрес в
  соединении (`CURLOPT_RESOLVE`): устранён повторный DNS-резолв на стороне cURL и
  закрыто окно подмены DNS между проверкой и подключением (DNS-rebinding).
- Стандартный клиент (`Client::create`) по умолчанию использует общий кэш DNS и
  TLS-сессий (`ShareHandle`).
- Внутренние оптимизации CPU: конвейер middleware собирается один раз на клиент;
  режим приёмника тела в накопителе ответа вычисляется заранее.

### Добавлено

- `Uri::effectivePort()` — эффективный порт запроса (заданный явно либо порт схемы
  по умолчанию: `443` для `https`, иначе `80`).

## [1.1.0] - 2026-09-03

### Добавлено

- Загрузка файлов через `UploadFile`: файл с диска (`fromPath`) или из памяти
  (`fromString`), задание MIME-типа части и отправляемого имени файла.
- `Body::multipart()` и `PendingRequest::withMultipart()` принимают путь,
  `UploadFile` или список значений; несколько файлов в одном поле
  разворачиваются в `имя[0]`, `имя[1]`, … Поддержка `CURLStringFile` в
  предпросмотре тела и экспорте команды `curl`.
- Разбор тела ответа: `Response::xml()`, `Response::yaml()`, `Response::neon()`
  и `Response::parsed()` с автоопределением формата по `Content-Type` и
  содержимому. Перечисление `BodyFormat` и исключение `ResponseFormatException`
  (в том числе при противоречии заголовка и содержимого).
- `Response` реализует `Stringable`: приведение к строке возвращает тело ответа.

### Изменено

- `Response::json()` переведён на `cloud-castle/parser-json` (поведение
  сохранено, единый стек разбора форматов).
- Добавлены зависимости `cloud-castle/parser-json`, `cloud-castle/parser-xml`,
  `cloud-castle/parser-yaml`, `cloud-castle/parser-neon` для разбора тела
  ответа; сетевой слой по-прежнему требует только `ext-curl`.

## [1.0.0] - 2026-09-02

### Добавлено

- Текучий конструктор запроса `PendingRequest` и клиент `Client` со стандартным
  конвейером middleware (повторы → перенаправления → защита от SSRF).
- Статический фасад `Curl` для разовых запросов.
- Параллельный пул `Pool` на `curl_multi` с окном конкурентности и независимыми
  результатами `PoolResult`.
- Общий пул `ShareHandle` (`curl_share`): DNS, TLS-сессии, cookie, соединения.
- Cookie (RFC 6265): `Cookie`, `CookieJar` (сохранение в файл), `CookieMiddleware`.
- Тело запроса `Body`: сырое, JSON, форма, multipart с файлами, потоковая
  выгрузка файла.
- Потоковая загрузка ответа в файл или обработчик чанков, докачка (`Range`),
  обратный вызов прогресса.
- Ретраи `RetryMiddleware` с `Backoff` (экспоненциальный backoff + джиттер),
  учётом `Retry-After`, повтором по кодам и сетевым сбоям/таймаутам.
- Перенаправления `RedirectMiddleware`: 301/302/303 → GET, снятие учётных данных
  при смене хоста, повторная проверка SSRF на каждом хопе.
- Безопасность: защита от SSRF (`SsrfGuard`), маскирование секретов (`Redactor`),
  безопасный TLS по умолчанию, mTLS и пиннинг сертификата (`Tls`), лимит размера
  ответа.
- Диагностика: тайминги (`Timing`), экспорт запроса в команду `curl`
  (`CurlCommandExporter`), мок-обработчик (`MockHandler`).
- Прокси (`Proxy`): HTTP/SOCKS5, аутентификация, туннелирование.
- Полный стек качества: PHPStan max, Psalm errorLevel 1, PHPMD, Deptrac, Rector,
  PHP CS Fixer, PHPCS; 100% покрытие строк, MSI 100%.

## [0.1.0] - 2026-07-23

### Добавлено

- Первоначальный скелет пакета: структура каталогов, стек качества, CI/CD GitVerse.

---

**🇷🇺 Русский** · [🇬🇧 English](docs/en/CHANGELOG.md) · [🇩🇪 Deutsch](docs/de/CHANGELOG.md) · [🇫🇷 Français](docs/fr/CHANGELOG.md) · [🇪🇸 Español](docs/es/CHANGELOG.md) · [🇮🇹 Italiano](docs/it/CHANGELOG.md)
