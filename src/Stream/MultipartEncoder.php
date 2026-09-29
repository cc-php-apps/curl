<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Stream;

use CloudCastle\Curl\Exception\RequestException;

/**
 * Кодирование `multipart/form-data` (RFC 7578) без участия cURL.
 *
 * Нужен обработчику {@see StreamHandler}: потоковые обёртки PHP принимают тело
 * только строкой, поэтому части с файлами (`CURLFile`, `CURLStringFile`)
 * сериализуются здесь. Имена полей и файлов экранируются, переводы строк в них
 * запрещены — это закрывает внедрение заголовков частей.
 *
 * @internal
 */
final class MultipartEncoder
{
    /**
     * @param string $boundary граница частей
     */
    public function __construct(private readonly string $boundary)
    {
    }

    /**
     * Создать кодировщик со случайной криптостойкой границей.
     *
     * @return self кодировщик
     */
    public static function random(): self
    {
        return new self('----CloudCastle' . bin2hex(random_bytes(12)));
    }

    /**
     * Значение заголовка `Content-Type` для закодированного тела.
     *
     * @return string тип содержимого с границей
     */
    public function contentType(): string
    {
        return 'multipart/form-data; boundary=' . $this->boundary;
    }

    /**
     * Закодировать поля и файлы.
     *
     * @param array<array-key, string|\CURLFile|\CURLStringFile> $fields поля формы
     *
     * @return string тело запроса
     *
     * @throws RequestException если имя содержит перевод строки или файл не читается
     */
    public function encode(array $fields): string
    {
        $body = '';

        foreach ($fields as $name => $value) {
            $body .= '--' . $this->boundary . "\r\n" . $this->part((string) $name, $value);
        }

        return $body . '--' . $this->boundary . "--\r\n";
    }

    /**
     * Закодировать одну часть.
     *
     * @param string $name имя поля
     * @param string|\CURLFile|\CURLStringFile $value значение
     *
     * @return string часть с заголовками
     *
     * @throws RequestException если имя содержит перевод строки или файл не читается
     */
    private function part(string $name, string|\CURLFile|\CURLStringFile $value): string
    {
        $disposition = 'Content-Disposition: form-data; name="' . $this->quote($name) . '"';

        if (\is_string($value)) {
            return $disposition . "\r\n\r\n" . $value . "\r\n";
        }

        [$filename, $mime, $content] = $value instanceof \CURLFile
            ? [$value->getPostFilename(), $value->getMimeType(), $this->read($value->getFilename())]
            : [$value->postname, $value->mime, $value->data];

        return $disposition . '; filename="' . $this->quote($filename) . "\"\r\n"
            . 'Content-Type: ' . ($mime === '' ? 'application/octet-stream' : $mime) . "\r\n\r\n"
            . $content . "\r\n";
    }

    /**
     * Экранировать имя для заголовка части.
     *
     * @param string $value имя поля или файла
     *
     * @return string экранированное имя
     *
     * @throws RequestException если имя содержит перевод строки
     */
    private function quote(string $value): string
    {
        if (strpbrk($value, "\r\n") !== false) {
            throw new RequestException('Имя части multipart не может содержать перевод строки.');
        }

        return str_replace(['\\', '"'], ['\\\\', '\\"'], $value);
    }

    /**
     * Прочитать файл части.
     *
     * @param string $path путь к файлу
     *
     * @return string содержимое
     *
     * @throws RequestException если файл не читается
     */
    private function read(string $path): string
    {
        $content = @file_get_contents($path);

        if ($content === false) {
            throw RequestException::unreadableUploadFile($path);
        }

        return $content;
    }
}
