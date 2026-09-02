<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

use CloudCastle\Curl\Exception\JsonException;
use CloudCastle\Curl\Exception\RequestException;
use CURLFile;

/**
 * Тело исходящего запроса.
 *
 * Инкапсулирует полезную нагрузку и подразумеваемый заголовок `Content-Type`:
 * сырые данные, JSON, форму `application/x-www-form-urlencoded`, multipart с
 * файлами (`CURLFile`) или потоковую выгрузку файла с диска. Пустое тело
 * представлено {@see Body::none()}.
 *
 * @api
 */
final class Body
{
    /**
     * @param string|array<string, string|CURLFile>|null $postFields значение для `CURLOPT_POSTFIELDS`
     * @param string|null $contentType подразумеваемый `Content-Type`
     * @param string|null $uploadFile путь к файлу для потоковой выгрузки (`CURLOPT_UPLOAD`)
     * @param int|null $size известный размер тела в байтах или `null`
     */
    private function __construct(
        private readonly string|array|null $postFields,
        private readonly ?string $contentType,
        private readonly ?string $uploadFile = null,
        private readonly ?int $size = null,
    ) {
    }

    /**
     * Пустое тело.
     *
     * @return self тело без содержимого
     */
    public static function none(): self
    {
        return new self(null, null, null, 0);
    }

    /**
     * Сырое тело с произвольным содержимым.
     *
     * @param string $content содержимое тела
     * @param string|null $contentType значение `Content-Type` (по умолчанию не задаётся)
     *
     * @return self сырое тело
     */
    public static function raw(string $content, ?string $contentType = null): self
    {
        return new self($content, $contentType, null, strlen($content));
    }

    /**
     * Тело JSON.
     *
     * @param mixed $data кодируемые данные
     * @param int $flags флаги `json_encode`
     *
     * @return self тело `application/json`
     *
     * @throws JsonException если данные не кодируются в JSON
     */
    public static function json(mixed $data, int $flags = 0): self
    {
        $encoded = json_encode($data, $flags);

        if ($encoded === false) {
            throw JsonException::encodeFailed(json_last_error_msg());
        }

        return new self($encoded, 'application/json', null, strlen($encoded));
    }

    /**
     * Тело формы `application/x-www-form-urlencoded`.
     *
     * @param array<string, scalar|array<array-key, scalar>> $fields поля формы
     *
     * @return self тело формы
     */
    public static function form(array $fields): self
    {
        $encoded = http_build_query($fields, '', '&', PHP_QUERY_RFC1738);

        return new self($encoded, 'application/x-www-form-urlencoded', null, strlen($encoded));
    }

    /**
     * Multipart-тело с полями и файлами.
     *
     * @param array<string, string> $fields текстовые поля формы
     * @param array<string, string> $files карта «имя поля → путь к файлу»
     *
     * @return self тело `multipart/form-data` (границу задаёт cURL)
     *
     * @throws RequestException если файл недоступен для чтения
     */
    public static function multipart(array $fields = [], array $files = []): self
    {
        $payload = [];

        foreach ($fields as $name => $value) {
            $payload[$name] = $value;
        }

        foreach ($files as $name => $path) {
            if (!is_file($path) || !is_readable($path)) {
                throw RequestException::unreadableUploadFile($path);
            }

            $payload[$name] = new CURLFile($path);
        }

        return new self($payload, null);
    }

    /**
     * Потоковая выгрузка файла с диска (`PUT`-подобная загрузка).
     *
     * Файл читается потоком, целиком в память не загружается.
     *
     * @param string $path путь к файлу
     * @param string|null $contentType значение `Content-Type`
     *
     * @return self тело потоковой выгрузки
     *
     * @throws RequestException если файл недоступен для чтения
     */
    public static function fromFile(string $path, ?string $contentType = null): self
    {
        if (!is_file($path) || !is_readable($path)) {
            throw RequestException::unreadableUploadFile($path);
        }

        $size = filesize($path);

        return new self(null, $contentType, $path, is_int($size) ? $size : null);
    }

    /**
     * Значение для `CURLOPT_POSTFIELDS`.
     *
     * @return string|array<string, string|CURLFile>|null полезная нагрузка или `null`
     */
    public function postFields(): string|array|null
    {
        return $this->postFields;
    }

    /**
     * Подразумеваемый `Content-Type`.
     *
     * @return string|null значение заголовка или `null`
     */
    public function contentType(): ?string
    {
        return $this->contentType;
    }

    /**
     * Путь к файлу потоковой выгрузки.
     *
     * @return string|null путь или `null`
     */
    public function uploadFile(): ?string
    {
        return $this->uploadFile;
    }

    /**
     * Известный размер тела.
     *
     * @return int|null размер в байтах или `null`, если неизвестен
     */
    public function size(): ?int
    {
        return $this->size;
    }

    /**
     * Является ли тело multipart-формой.
     *
     * @return bool `true`, если полезная нагрузка — массив полей/файлов
     */
    public function isMultipart(): bool
    {
        return is_array($this->postFields);
    }

    /**
     * Безопасный предпросмотр тела для диагностики и экспорта команды.
     *
     * @param int $limit максимальная длина строкового предпросмотра
     *
     * @return string человекочитаемое представление тела
     */
    public function preview(int $limit = 2048): string
    {
        if ($this->uploadFile !== null) {
            return '@' . $this->uploadFile;
        }

        if (is_array($this->postFields)) {
            return $this->multipartPreview();
        }

        if ($this->postFields === null) {
            return '';
        }

        return strlen($this->postFields) > $limit
            ? substr($this->postFields, 0, $limit) . '…'
            : $this->postFields;
    }

    /**
     * Сформировать предпросмотр multipart-полей.
     *
     * @return string перечень полей и файлов
     */
    private function multipartPreview(): string
    {
        /** @var array<string, string|CURLFile> $fields */
        $fields = $this->postFields;
        $parts = [];

        foreach ($fields as $name => $value) {
            $parts[] = $value instanceof CURLFile
                ? $name . '=@' . $value->getFilename()
                : $name . '=' . $value;
        }

        return implode('&', $parts);
    }
}
