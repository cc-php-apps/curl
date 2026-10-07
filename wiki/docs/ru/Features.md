**🇷🇺 Русский** · [🇬🇧 English](../en/Features.md) · [🇩🇪 Deutsch](../de/Features.md) · [🇫🇷 Français](../fr/Features.md) · [🇪🇸 Español](../es/Features.md) · [🇮🇹 Italiano](../it/Features.md)

# Возможности

Каждая возможность вынесена на отдельную страницу с примером и mermaid-диаграммой
жизненного цикла.

| Возможность | Страница | Кратко |
|---|---|---|
| Текучий API запроса | [Fluent-API](Feature-Fluent-API.md) | неизменяемый конструктор запроса |
| Параллельный пул | [Пул](Feature-Pool.md) | `curl_multi` с окном конкурентности |
| Разделяемый дескриптор | [Share](Feature-Share.md) | общий DNS/TLS/cookie-кэш |
| Cookie (RFC 6265) | [Cookie](Feature-Cookies.md) | разбор, хранение, отправка |
| Потоковая передача | [Стриминг](Feature-Streaming.md) | загрузка/выгрузка без буфера, докачка, прогресс |
| Загрузка файлов | [Загрузка файлов](Feature-Uploads.md) | multipart, несколько файлов, MIME/имя, из памяти |
| Разбор ответа | [Разбор ответа](Feature-Parsing.md) | JSON/XML/YAML/NEON, автоопределение формата |
| Производительность | [Производительность](Feature-Performance.md) | keep-alive, общий DNS/TLS-кэш, единый резолв SSRF |
| Ретраи | [Ретраи](Feature-Retries.md) | экспоненциальный backoff + `Retry-After` |
| Перенаправления | [Редиректы](Feature-Redirects.md) | ручные хопы с повторной проверкой SSRF |
| Защита от SSRF | [SSRF](Feature-Ssrf.md) | блок приватных сетей на каждом хопе |
| Безопасность | [Безопасность](Feature-Security.md) | маскирование секретов, mTLS, пиннинг, лимит ответа |
| Инструменты тестирования | [Тестирование](Feature-Testing-tools.md) | мок-обработчик, экспорт в команду `curl` |
| PSR-18 клиент | [Psr18](Feature-Psr18.md) | адаптер PSR-18 поверх всего конвейера |
| Промисы и асинхронность | [Promises](Feature-Promises.md) | `sendAsync`, `then`, `all`/`settle`/`any` |
| Базовый URI, шаблоны RFC 6570 и IDN | [Uri](Feature-Uri.md) | база, шаблоны RFC 6570, punycode |
| Middleware, хуки и история | [Middleware](Feature-Middleware.md) | хуки, история, исключения 4xx/5xx |
| Логирование PSR-3 | [Logging](Feature-Logging.md) | PSR-3 с маскированием секретов |
| HTTP-кэш (RFC 9111) | [Cache](Feature-Cache.md) | PSR-16, `Cache-Control`, `ETag`/`304` |
| Прокси и ротация | [Proxy](Feature-Proxy.md) | HTTP/SOCKS5, `no_proxy`, ротация с failover |
| Ограничение частоты запросов | [Rate-limit](Feature-Rate-limit.md) | скользящее окно, глобально или по хосту |
| Аутентификация | [Auth](Feature-Auth.md) | Basic, Bearer, Digest, NTLM, WSSE |
| Настройки по шаблону URL | [Scoping](Feature-Scoping.md) | настройки по регулярному выражению URL |
| Server-Sent Events | [Sse](Feature-Sse.md) | поток событий с переподключением |
| HAR: экспорт и воспроизведение | [Har](Feature-Har.md) | экспорт HAR 1.2 и воспроизведение |
| Транспорт без ext-curl | [Stream-transport](Feature-Stream-transport.md) | те же запросы без расширения cURL |
| Сегментная параллельная загрузка | [Segmented-download](Feature-Segmented-download.md) | параллельные `Range`-сегменты |
| HTTP/2 server push | [Server-push](Feature-Server-push.md) | приём push с защитой источника |

## Сравнение возможностей с аналогами

См. отдельную страницу [Сравнение с аналогами](Comparison.md) — таблицы
функционала, производительности, памяти, безопасности и качества кода с графой
🏆 Победитель для семи популярных решений и нативного ext-curl.

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Features.md) · [🇩🇪 Deutsch](../de/Features.md) · [🇫🇷 Français](../fr/Features.md) · [🇪🇸 Español](../es/Features.md) · [🇮🇹 Italiano](../it/Features.md)
