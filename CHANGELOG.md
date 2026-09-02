**🇷🇺 Русский** · [🇬🇧 English](docs/en/CHANGELOG.md) · [🇩🇪 Deutsch](docs/de/CHANGELOG.md) · [🇫🇷 Français](docs/fr/CHANGELOG.md) · [🇪🇸 Español](docs/es/CHANGELOG.md) · [🇮🇹 Italiano](docs/it/CHANGELOG.md)

<p align="center">
  <img src="assets/banner.svg" alt="CloudCastle Curl" width="100%">
</p>

# История изменений

Формат — [Keep a Changelog](https://keepachangelog.com/ru/1.1.0/),
версионирование — [SemVer](https://semver.org/lang/ru/).

## [Unreleased]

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
