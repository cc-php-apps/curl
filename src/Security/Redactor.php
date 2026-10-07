<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Security;

use CloudCastle\Curl\Headers;

/**
 * Маскирование секретов в диагностических данных.
 *
 * Скрывает учётные данные в URL (`https://user:pass@host`), значения
 * чувствительных заголовков (`Authorization`, `Cookie`, `Proxy-Authorization`,
 * `X-Api-Key` и др.) и произвольные строки-секреты. Применяется в сообщениях
 * исключений, при экспорте запроса в команду cURL и в отладочных дампах, чтобы
 * секреты не попадали в логи и трассировки.
 *
 * @api
 */
final class Redactor
{
    /** Строка-заглушка вместо секрета. */
    public const MASK = '***';

    /**
     * Имена заголовков (в нижнем регистре), значения которых всегда маскируются.
     *
     * @var array<string, true>
     */
    private readonly array $sensitiveHeaders;

    /**
     * Дополнительные строковые секреты, которые нужно вырезать из любого текста.
     *
     * @var list<string>
     */
    private array $secrets = [];

    /**
     * @param list<string> $extraHeaders дополнительные имена чувствительных заголовков
     */
    public function __construct(array $extraHeaders = [])
    {
        $default = [
            'authorization',
            'proxy-authorization',
            'cookie',
            'set-cookie',
            'x-api-key',
            'x-auth-token',
            'x-amz-security-token',
        ];

        $map = [];

        foreach ([...$default, ...$extraHeaders] as $name) {
            $map[strtolower($name)] = true;
        }

        $this->sensitiveHeaders = $map;
    }

    /**
     * Копия редактора с добавленным строковым секретом.
     *
     * @param string $secret значение, которое нужно скрывать (например, токен)
     *
     * @return self новый экземпляр
     */
    public function withSecret(string $secret): self
    {
        $clone = clone $this;

        if ($secret !== '') {
            $clone->secrets = [...$this->secrets, $secret];
        }

        return $clone;
    }

    /**
     * Чувствителен ли заголовок с указанным именем.
     *
     * @param string $name имя заголовка
     *
     * @return bool `true`, если значение заголовка нужно маскировать
     */
    public function isSensitiveHeader(string $name): bool
    {
        return $this->sensitiveHeaders[strtolower($name)] ?? false;
    }

    /**
     * Убрать учётные данные из URL, оставив схему, хост, порт, путь и запрос.
     *
     * @param string $url исходный URL
     *
     * @return string URL без данных пользователя и пароля
     */
    public function redactUrl(string $url): string
    {
        $result = preg_replace('#^([a-zA-Z][a-zA-Z0-9+.\-]*://)[^/@]*@#', '$1' . self::MASK . '@', $url);

        return $this->redactString($result ?? $url);
    }

    /**
     * Замаскировать значение заголовка, если он чувствительный.
     *
     * @param string $name имя заголовка
     * @param string $value значение заголовка
     *
     * @return string исходное или замаскированное значение
     */
    public function redactHeaderValue(string $name, string $value): string
    {
        return $this->isSensitiveHeader($name) ? self::MASK : $this->redactString($value);
    }

    /**
     * Вернуть копию заголовков с замаскированными чувствительными значениями.
     *
     * @param Headers $headers исходные заголовки
     *
     * @return Headers заголовки, безопасные для вывода
     */
    public function redactHeaders(Headers $headers): Headers
    {
        $safe = new Headers();

        foreach ($headers->all() as $name => $values) {
            if ($this->isSensitiveHeader($name)) {
                $safe = $safe->with($name, self::MASK);

                continue;
            }

            $masked = [];

            foreach ($values as $value) {
                $masked[] = $this->redactString($value);
            }

            $safe = $safe->with($name, $masked);
        }

        return $safe;
    }

    /**
     * Замаскировать секреты в многострочном журнале (отладочный вывод cURL, дампы обмена).
     *
     * В строках вида `Имя: значение`, в том числе с префиксом `> ` или `< `
     * журнала cURL, значения чувствительных заголовков заменяются маской;
     * учётные данные в URL вырезаются в любом месте текста; известные
     * строковые секреты удаляются отовсюду.
     *
     * @param string $text исходный журнал
     *
     * @return string журнал, безопасный для вывода
     */
    public function redactLog(string $text): string
    {
        $headers = preg_replace_callback(
            '/^((?:[<>] )?)([\w-]+)(:[ \t]*)([^\r\n]*)/m',
            fn (array $match): string => $match[1] . $match[2] . $match[3]
                . ($this->isSensitiveHeader($match[2]) ? self::MASK : $match[4]),
            $text,
        ) ?? $text;
        $urls = preg_replace('#([a-zA-Z][a-zA-Z0-9+.\-]*://)[^/@\s]*@#', '$1' . self::MASK . '@', $headers) ?? $headers;

        return $this->redactString($urls);
    }

    /**
     * Вырезать известные строковые секреты из произвольного текста.
     *
     * @param string $text исходный текст
     *
     * @return string текст без известных секретов
     */
    public function redactString(string $text): string
    {
        if ($this->secrets === []) {
            return $text;
        }

        return str_replace($this->secrets, self::MASK, $text);
    }
}
