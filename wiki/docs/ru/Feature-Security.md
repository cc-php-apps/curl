**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Security.md) · [🇩🇪 Deutsch](../de/Feature-Security.md) · [🇫🇷 Français](../fr/Feature-Security.md) · [🇪🇸 Español](../es/Feature-Security.md) · [🇮🇹 Italiano](../it/Feature-Security.md)

# Безопасность

Помимо [защиты от SSRF](Feature-Ssrf.md) пакет закрывает ещё несколько типовых
рисков HTTP-клиента.

## Маскирование секретов

При экспорте запроса в команду `curl` и в сообщениях об ошибках чувствительные
данные (`Authorization`, токены, пароли в URL, cookie) заменяются на `***` —
их безопасно писать в логи.

```php
use CloudCastle\Curl\Curl;

echo Curl::request('https://api.example.com')
    ->withBearerToken('очень-секретный-токен')
    ->toCurlCommand();   // Authorization замаскирован
```

## mTLS и пиннинг сертификата

```php
use CloudCastle\Curl\Curl;
use CloudCastle\Curl\Tls;

$tls = new Tls(
    clientCert: '/path/client.pem',
    clientKey: '/path/client.key',
    pinnedPublicKey: 'sha256//BASE64…',
);

Curl::request('https://secure.example.com')->withTls($tls)->get();
```

## Лимит размера ответа

Ответ ограничивается сверху ещё во время приёма — защита от переполнения памяти
недоверенным сервером. При превышении бросается `ResponseSizeException`.

```php
Curl::request($url)->withMaxResponseSize(5 * 1024 * 1024)->get(); // 5 МБ
```

## Безопасный TLS по умолчанию

Проверка сертификата и хоста включена по умолчанию; отключение
(`withoutTlsVerification()`) — только для отладки.

## Жизненный цикл (маскирование)

```mermaid
flowchart LR
    A[запрос с секретами] --> B{экспорт или ошибка?}
    B -->|toCurlCommand| C[Redactor: заменить секреты на ***]
    B -->|исключение| C
    C --> D[безопасная строка для логов]
    A -->|реальный обмен| E[секреты уходят только на целевой хост]
```

---

**🇷🇺 Русский** · [🇬🇧 English](../en/Feature-Security.md) · [🇩🇪 Deutsch](../de/Feature-Security.md) · [🇫🇷 Français](../fr/Feature-Security.md) · [🇪🇸 Español](../es/Feature-Security.md) · [🇮🇹 Italiano](../it/Feature-Security.md)
