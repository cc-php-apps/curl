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

## Сравнение возможностей с аналогами

См. отдельную страницу [Сравнение с аналогами](Comparison.md) — таблицы
функционала, производительности, памяти, безопасности и качества кода с графой
🏆 Победитель для пяти популярных решений.

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Features.md) · [🇩🇪 Deutsch](../de/Features.md) · [🇫🇷 Français](../fr/Features.md) · [🇪🇸 Español](../es/Features.md) · [🇮🇹 Italiano](../it/Features.md)
