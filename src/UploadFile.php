<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

use CloudCastle\Curl\Exception\RequestException;
use CURLFile;
use CURLStringFile;

/**
 * Описание одного файла для multipart-загрузки.
 *
 * Позволяет задать источник (файл на диске или содержимое в памяти), MIME-тип
 * части и «отправляемое имя файла» (`filename` в заголовке части). Строит
 * нативный дескриптор cURL: {@see CURLFile} для файла с диска или
 * {@see CURLStringFile} для данных из памяти.
 *
 * Используется в {@see Body::multipart()} и {@see PendingRequest::withMultipart()}
 * там, где нужен контроль над MIME-типом/именем или отправка нескольких файлов
 * в одном поле. Простой путь к файлу (строка) по-прежнему принимается напрямую.
 *
 * @api
 */
final class UploadFile
{
    /**
     * @param string|null $path путь к файлу на диске или `null` для данных из памяти
     * @param string|null $contents содержимое файла в памяти или `null` для файла с диска
     * @param string|null $fileName отправляемое имя файла или `null`
     * @param string|null $mimeType MIME-тип части или `null`
     */
    private function __construct(
        private readonly ?string $path,
        private readonly ?string $contents,
        private readonly ?string $fileName,
        private readonly ?string $mimeType,
    ) {
    }

    /**
     * Файл с диска.
     *
     * @param string $path путь к файлу
     * @param string|null $mimeType MIME-тип части (по умолчанию определяет cURL)
     * @param string|null $fileName отправляемое имя (по умолчанию — базовое имя файла)
     *
     * @return self описание файла с диска
     *
     * @throws RequestException если файл недоступен для чтения
     */
    public static function fromPath(string $path, ?string $mimeType = null, ?string $fileName = null): self
    {
        if (!is_file($path) || !is_readable($path)) {
            throw RequestException::unreadableUploadFile($path);
        }

        return new self($path, null, $fileName, $mimeType);
    }

    /**
     * Файл из содержимого в памяти (без чтения с диска).
     *
     * @param string $contents содержимое файла
     * @param string $fileName отправляемое имя файла
     * @param string|null $mimeType MIME-тип части (по умолчанию `application/octet-stream`)
     *
     * @return self описание файла из памяти
     */
    public static function fromString(string $contents, string $fileName, ?string $mimeType = null): self
    {
        return new self(null, $contents, $fileName, $mimeType);
    }

    /**
     * Построить нативный дескриптор cURL для части multipart.
     *
     * @return CURLFile|CURLStringFile дескриптор файла для `CURLOPT_POSTFIELDS`
     */
    public function toCurlFile(): CURLFile|CURLStringFile
    {
        if ($this->contents !== null) {
            return new CURLStringFile(
                $this->contents,
                $this->fileName ?? '',
                $this->mimeType ?? 'application/octet-stream',
            );
        }

        return new CURLFile($this->path ?? '', $this->mimeType ?? '', $this->fileName ?? '');
    }
}
