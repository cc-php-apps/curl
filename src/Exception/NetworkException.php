<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Exception;

/**
 * Сетевая ошибка обмена (соединение, DNS, TLS, разрыв).
 *
 * Соответствует ненулевому коду ошибки cURL при выполнении запроса. Текст
 * ошибки cURL проходит через редактор секретов, поэтому в сообщение не попадают
 * значения авторизации из URL.
 *
 * @api
 */
class NetworkException extends CurlException
{
    /**
     * @param string $message человекочитаемое описание ошибки
     * @param int $curlErrno код ошибки cURL (`curl_errno`)
     * @param string $reason причина сбоя без метода и URL (пустая строка — совпадает с сообщением)
     */
    public function __construct(
        string $message,
        private readonly int $curlErrno = 0,
        private readonly string $reason = '',
    ) {
        parent::__construct($message, $curlErrno);
    }

    /**
     * Собрать исключение из результата обмена cURL.
     *
     * @param string $method метод запроса
     * @param string $safeUrl URL без учётных данных (уже отредактированный)
     * @param string $error текст ошибки cURL
     * @param int $errno код ошибки cURL
     *
     * @return self исключение с описанием
     */
    public static function fromCurl(string $method, string $safeUrl, string $error, int $errno): self
    {
        $detail = $error === '' ? 'неизвестная ошибка cURL' : $error;

        return new self(
            sprintf('Сбой запроса %s %s: %s (errno %d).', $method, $safeUrl, $detail, $errno),
            $errno,
            $detail,
        );
    }

    /**
     * Не удалось инициализировать дескриптор cURL.
     *
     * @return self исключение с описанием
     */
    public static function initFailed(): self
    {
        return new self('Не удалось инициализировать дескриптор cURL.');
    }

    /**
     * Код ошибки cURL.
     *
     * @return int значение `curl_errno` (0, если неизвестно)
     */
    public function curlErrno(): int
    {
        return $this->curlErrno;
    }

    /**
     * Причина сбоя без метода и URL.
     *
     * Годится для сообщений, где адрес запроса показывать нельзя: в строке
     * запроса бывают значения параметров. Секреты из текста cURL уже вырезаны.
     *
     * @return string текст ошибки cURL или сообщение целиком, если причина не выделена
     */
    public function reason(): string
    {
        return $this->reason === '' ? $this->getMessage() : $this->reason;
    }
}
