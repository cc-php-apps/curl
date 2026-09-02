<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

use CloudCastle\Curl\Exception\CurlException;

/**
 * Обёртка над `curl_share` — общий пул данных для нескольких запросов.
 *
 * Позволяет переиспользовать между отдельными обменами кэш DNS, TLS-сессии,
 * cookie и (при поддержке сборкой cURL) пул соединений, экономя рукопожатия и
 * разрешение имён. Дескриптор освобождается методом {@see ShareHandle::close()}
 * или в деструкторе.
 *
 * Функции `curl_share_*` вызываются без указания пространства имён — в тестах их
 * можно подменить.
 *
 * @api
 */
final class ShareHandle
{
    /** Дескриптор общего пула или `null` после закрытия. */
    private ?\CurlShareHandle $handle;

    /**
     * @param bool $shareDns переиспользовать кэш DNS
     * @param bool $shareSsl переиспользовать TLS-сессии
     * @param bool $shareCookies переиспользовать cookie
     * @param bool $shareConnections переиспользовать пул соединений (если поддерживается)
     */
    public function __construct(
        bool $shareDns = true,
        bool $shareSsl = true,
        bool $shareCookies = false,
        bool $shareConnections = false,
    ) {
        $handle = curl_share_init();
        $this->handle = $handle;

        $this->enable($handle, CURL_LOCK_DATA_DNS, $shareDns);
        $this->enable($handle, CURL_LOCK_DATA_SSL_SESSION, $shareSsl);
        $this->enable($handle, CURL_LOCK_DATA_COOKIE, $shareCookies);

        if ($shareConnections) {
            $this->enable($handle, CURL_LOCK_DATA_CONNECT, true);
        }
    }

    /**
     * Дескриптор общего пула для передачи в `CURLOPT_SHARE`.
     *
     * @return \CurlShareHandle дескриптор
     *
     * @throws CurlException если дескриптор уже закрыт
     */
    public function handle(): \CurlShareHandle
    {
        if (!$this->handle instanceof \CurlShareHandle) {
            throw new CurlException('Дескриптор общего пула cURL уже закрыт.');
        }

        return $this->handle;
    }

    /**
     * Закрыт ли дескриптор.
     *
     * @return bool `true`, если пул закрыт
     */
    public function isClosed(): bool
    {
        return !$this->handle instanceof \CurlShareHandle;
    }

    /**
     * Освободить дескриптор общего пула.
     *
     * `curl_share_close()` не вызывается: с PHP 8.0 функция ничего не делает, а с
     * 8.5 объявлена устаревшей. Сброс ссылки на дескриптор освобождает ресурс
     * штатным сборщиком мусора PHP.
     */
    public function close(): void
    {
        $this->handle = null;
    }

    /**
     * Включить общий доступ к указанному виду данных.
     *
     * @param \CurlShareHandle $handle дескриптор общего пула
     * @param int $data вид данных (`CURL_LOCK_DATA_*`)
     * @param bool $enabled включать ли общий доступ
     */
    private function enable(\CurlShareHandle $handle, int $data, bool $enabled): void
    {
        if (!$enabled) {
            return;
        }

        if (curl_share_setopt($handle, CURLSHOPT_SHARE, $data) === false) {
            throw new CurlException('Не удалось настроить общий доступ cURL.');
        }
    }
}
