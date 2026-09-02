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
     */
    public function __construct(string $message, private readonly int $curlErrno = 0)
    {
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
}
