<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

/**
 * Версия протокола HTTP, запрашиваемая у транспорта cURL.
 *
 * Значение перечисления отображается на соответствующую константу `CURL_HTTP_VERSION_*`.
 * `Http2PriorKnowledge` и `Http3` доступны только при сборке cURL с их поддержкой;
 * при её отсутствии cURL сам откатится на доступную версию.
 *
 * @api
 */
enum HttpVersion: string
{
    /** Договорённость по умолчанию (cURL выбирает версию сам). */
    case Default = 'default';

    /** Принудительно HTTP/1.0. */
    case Http10 = '1.0';

    /** Принудительно HTTP/1.1. */
    case Http11 = '1.1';

    /** HTTP/2 с апгрейдом (для https — через ALPN). */
    case Http2 = '2';

    /** HTTP/2 без предварительного согласования (cleartext, prior knowledge). */
    case Http2PriorKnowledge = '2prior';

    /** HTTP/3 (QUIC) — требует cURL с поддержкой HTTP/3. */
    case Http3 = '3';

    /**
     * Соответствующая константа cURL (`CURL_HTTP_VERSION_*`).
     *
     * Для версий, чьи константы отсутствуют в текущей сборке cURL, возвращается
     * ближайшее безопасное значение, чтобы вызов `curl_setopt` не привёл к ошибке.
     *
     * @return int значение опции `CURLOPT_HTTP_VERSION`
     */
    public function curlValue(): int
    {
        return match ($this) {
            self::Default => CURL_HTTP_VERSION_NONE,
            self::Http10 => CURL_HTTP_VERSION_1_0,
            self::Http11 => CURL_HTTP_VERSION_1_1,
            self::Http2 => CURL_HTTP_VERSION_2_0,
            self::Http2PriorKnowledge => self::constantValue(
                'CURL_HTTP_VERSION_2_PRIOR_KNOWLEDGE',
                CURL_HTTP_VERSION_2_0,
            ),
            self::Http3 => self::constantValue('CURL_HTTP_VERSION_3', CURL_HTTP_VERSION_2_0),
        };
    }

    /**
     * Прочитать значение константы cURL по имени с безопасным запасным значением.
     *
     * @param string $name имя константы cURL
     * @param int $fallback значение, если константа не определена в сборке
     *
     * @return int значение константы либо запасное значение
     */
    private static function constantValue(string $name, int $fallback): int
    {
        /** @var int|null $value */
        $value = \defined($name) ? \constant($name) : null;

        return \is_int($value) ? $value : $fallback;
    }
}
