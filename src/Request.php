<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

/**
 * Неизменяемое описание исходящего запроса.
 *
 * Содержит метод, адрес, заголовки, тело, учётные данные и настройки выполнения,
 * а также директивы передачи: приёмник тела ответа (файл или обработчик потока),
 * обратный вызов прогресса и смещение докачки. Все модификаторы возвращают
 * новый экземпляр — запрос безопасно передавать через конвейер middleware.
 *
 * @api
 */
final class Request
{
    /** Тело запроса. */
    private readonly Body $body;

    /**
     * @param non-empty-string $method метод HTTP (нормализованный)
     * @param Uri $uri адрес запроса
     * @param Headers $headers заголовки запроса
     * @param Body|null $body тело запроса (`null` — пустое тело)
     * @param Auth|null $auth учётные данные аутентификации или `null`
     * @param RequestOptions $options настройки выполнения
     * @param string|(callable(string): mixed)|null $sink приёмник тела ответа (путь к файлу или обработчик чанков)
     * @param (callable(int, int, int, int): void)|null $progress обратный вызов прогресса
     * @param int $resumeFrom смещение докачки в байтах (0 — с начала)
     * @param (callable(int, Headers): mixed)|null $onHeaders проверка заголовков ответа до приёма тела
     *        (возврат `false` отменяет передачу)
     */
    public function __construct(
        private readonly string $method,
        private readonly Uri $uri,
        private readonly Headers $headers = new Headers(),
        ?Body $body = null,
        private readonly ?Auth $auth = null,
        private readonly RequestOptions $options = new RequestOptions(),
        private readonly mixed $sink = null,
        private readonly mixed $progress = null,
        private readonly int $resumeFrom = 0,
        private readonly mixed $onHeaders = null,
    ) {
        $this->body = $body ?? Body::none();
    }

    /**
     * Метод HTTP.
     *
     * @return non-empty-string нормализованный метод
     */
    public function method(): string
    {
        return $this->method;
    }

    /**
     * Адрес запроса.
     *
     * @return Uri разобранный URI
     */
    public function uri(): Uri
    {
        return $this->uri;
    }

    /**
     * Заголовки запроса.
     *
     * @return Headers набор заголовков
     */
    public function headers(): Headers
    {
        return $this->headers;
    }

    /**
     * Тело запроса.
     *
     * @return Body тело
     */
    public function body(): Body
    {
        return $this->body;
    }

    /**
     * Учётные данные аутентификации.
     *
     * @return Auth|null учётные данные или `null`
     */
    public function auth(): ?Auth
    {
        return $this->auth;
    }

    /**
     * Настройки выполнения.
     *
     * @return RequestOptions настройки
     */
    public function options(): RequestOptions
    {
        return $this->options;
    }

    /**
     * Приёмник тела ответа.
     *
     * @return string|(callable(string): mixed)|null путь к файлу, обработчик чанков или `null`
     */
    public function sink(): string|callable|null
    {
        return $this->sink;
    }

    /**
     * Обратный вызов прогресса.
     *
     * @return (callable(int, int, int, int): void)|null обработчик прогресса или `null`
     */
    public function progress(): ?callable
    {
        return $this->progress;
    }

    /**
     * Смещение докачки.
     *
     * @return int число байт, которые нужно пропустить
     */
    public function resumeFrom(): int
    {
        return $this->resumeFrom;
    }

    /**
     * Проверка заголовков ответа до приёма тела.
     *
     * @return (callable(int, Headers): mixed)|null обработчик или `null`
     */
    public function onHeaders(): ?callable
    {
        return $this->onHeaders;
    }

    /**
     * Копия с другим адресом.
     *
     * @param Uri $uri новый адрес
     *
     * @return self новый запрос
     */
    public function withUri(Uri $uri): self
    {
        return $this->replace(['uri' => $uri]);
    }

    /**
     * Копия с другим методом.
     *
     * @param non-empty-string $method новый метод
     *
     * @return self новый запрос
     */
    public function withMethod(string $method): self
    {
        return $this->replace(['method' => $method]);
    }

    /**
     * Копия с другими заголовками.
     *
     * @param Headers $headers новый набор заголовков
     *
     * @return self новый запрос
     */
    public function withHeaders(Headers $headers): self
    {
        return $this->replace(['headers' => $headers]);
    }

    /**
     * Копия с другим телом.
     *
     * @param Body $body новое тело
     *
     * @return self новый запрос
     */
    public function withBody(Body $body): self
    {
        return $this->replace(['body' => $body]);
    }

    /**
     * Копия с другими настройками.
     *
     * @param RequestOptions $options новые настройки
     *
     * @return self новый запрос
     */
    public function withOptions(RequestOptions $options): self
    {
        return $this->replace(['options' => $options]);
    }

    /**
     * Копия без учётных данных аутентификации.
     *
     * @return self новый запрос без аутентификации
     */
    public function withoutAuth(): self
    {
        return $this->replace(['auth' => false]);
    }

    /**
     * Построить копию с заменой части полей.
     *
     * @param array{
     *     method?: non-empty-string,
     *     uri?: Uri,
     *     headers?: Headers,
     *     body?: Body,
     *     auth?: Auth|false,
     *     options?: RequestOptions
     * } $changes заменяемые поля
     *
     * @return self новый запрос
     */
    private function replace(array $changes): self
    {
        return new self(
            $changes['method'] ?? $this->method,
            $changes['uri'] ?? $this->uri,
            $changes['headers'] ?? $this->headers,
            $changes['body'] ?? $this->body,
            \array_key_exists('auth', $changes) ? ($changes['auth'] === false ? null : $changes['auth']) : $this->auth,
            $changes['options'] ?? $this->options,
            $this->sink,
            $this->progress,
            $this->resumeFrom,
            $this->onHeaders,
        );
    }
}
