**🇷🇺 Русский** · [🇬🇧 English](docs/en/CHANGELOG.md) · [🇩🇪 Deutsch](docs/de/CHANGELOG.md) · [🇫🇷 Français](docs/fr/CHANGELOG.md) · [🇪🇸 Español](docs/es/CHANGELOG.md) · [🇮🇹 Italiano](docs/it/CHANGELOG.md)

<p align="center">
  <img src="assets/banner.svg" alt="CloudCastle Curl" width="100%">
</p>

# История изменений

Формат — [Keep a Changelog](https://keepachangelog.com/ru/1.1.0/),
версионирование — [SemVer](https://semver.org/lang/ru/).

## [Unreleased]

## [1.4.0] - 2026-10-07

### Добавлено

- `VerboseLog` — отладочный журнал cURL (`CURLOPT_VERBOSE`) с маскированием секретов:
  значения чувствительных заголовков, учётные данные в URL и строки-секреты редактора
  заменяются на `***`; приёмник — поток, функция или PSR-3 логгер. Подключается
  параметром `Tuning(verbose: ...)`, сбрасывается после каждого обмена в `CurlHandler` и `Pool`.
- `Redactor::redactLog()` — маскирование многострочного журнала (строки `Имя: значение`,
  в том числе с префиксами `> `/`< ` вывода cURL).
- `NetworkException::reason()` — причина сетевого сбоя без метода и URL.

## [1.3.0] - 2026-09-29

### Добавлено

- PSR-18: `Psr18\Psr18Client` (с автопоиском фабрик PSR-17) и исключения
  `Psr18\NetworkError`/`RequestError`.
- Асинхронность: `Promise` (`then`, `wait`, `all`, `settle`, `any`) и
  `Client::sendAsync()`.
- Встраивание в event loop: `Pool::tick()` выполняет неблокирующий шаг и
  возвращает готовые результаты, `Pool::isIdle()` сообщает о завершении.
- HTTP/2 server push: `Pool::acceptServerPush()` с фильтром и проверкой
  источника; принятые ресурсы выдаются результатами с ключом `push:<URL>`.
- Базовый URI (`Client::withBaseUri()`), шаблоны URI RFC 6570 (`UriTemplate`,
  переменные в `Client::request()`), IDN-домены (`Idn`, punycode).
- Middleware: `LogMiddleware` (PSR-3), `HistoryMiddleware`, `HookMiddleware`,
  `CacheMiddleware` (RFC 9111 поверх PSR-16), `RateLimitMiddleware`,
  `ProxyRotationMiddleware`, `ScopingMiddleware` (настройки по шаблону URL),
  `WsseAuthMiddleware`, `HttpErrorMiddleware` (`HttpStatusException` на 4xx/5xx).
- Server-Sent Events (`EventSource\EventSource`), экспорт и воспроизведение HAR
  (`Har\HarExporter`, `Har\HarHandler`), транспорт без `ext-curl`
  (`Stream\StreamHandler`), сегментная параллельная загрузка (`SegmentedDownload`).
- Опции: привязка к интерфейсу, таймаут простоя, управление `Expect`,
  verbose-журнал, цепочка сертификатов, минимальная версия TLS, ограничение
  скорости, задержка перед отправкой, проверка заголовков до приёма тела и
  досрочное прерывание.
- Автоматические таблицы сравнения с шестью аналогами (`composer docs:build`)
  и тесты утечек памяти на реальной сети.

### Изменено

- Потоковая загрузка в файл пишется самим cURL (`CURLOPT_FILE`) с буфером
  приёма 256 КиБ — без копирования фрагментов в строки PHP: быстрее и с
  постоянной памятью; предел размера тела проверяется по счётчику прогресса.
- Классы, нужные только для ошибок и IDN-доменов (`Security\Redactor`, `Idn`),
  больше не загружаются на успешном пути ASCII-запросов.
- `Client::create()` по умолчанию разделяет между обменами и пулами кэш
  соединений (`ShareHandle(shareConnections: true)`): повторные пачки
  параллельных запросов к тем же хостам не открывают соединения заново.
- Разбор заголовков ответа собирает набор за один проход (`Headers::fromGroups`)
  вместо копирования неизменяемого набора на каждую строку.
- Сборка результата обмена пула вынесена во внутренний `Handler\ExchangeOutcome`.

## [1.2.1] - 2026-09-03

### Изменено

- Производительность: постоянная часть опций cURL (TLS, таймауты, версия
  протокола, прокси) зависит только от `RequestOptions` и в пределах жизни
  клиента не меняется, поэтому вычисляется один раз и переиспользуется — на
  каждый запрос пересобирается лишь переменная часть (адрес, метод, заголовки,
  тело). Сборка набора опций ускорена примерно вдвое.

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
