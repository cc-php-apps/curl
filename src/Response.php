<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

use CloudCastle\Curl\Exception\JsonException;

/**
 * Неизменяемый ответ на запрос.
 *
 * Содержит код состояния, заголовки, тело, тайминги и итоговый адрес (с учётом
 * перенаправлений). Предоставляет удобные проверки класса статуса и разбор тела
 * как JSON. При потоковой загрузке в файл тело в памяти не хранится — доступен
 * путь назначения через {@see Response::sinkPath()}.
 *
 * @api
 */
final class Response
{
    /**
     * @param int $status код состояния HTTP
     * @param string $reason пояснительная фраза статуса
     * @param Headers $headers заголовки ответа
     * @param string $body тело ответа (пустое при потоковой загрузке в файл)
     * @param Timing $timing тайминги выполнения
     * @param string $effectiveUrl итоговый адрес после перенаправлений
     * @param string|null $sinkPath путь файла-приёмника при потоковой загрузке
     */
    public function __construct(
        private readonly int $status,
        private readonly string $reason,
        private readonly Headers $headers,
        private readonly string $body,
        private readonly Timing $timing = new Timing(),
        private readonly string $effectiveUrl = '',
        private readonly ?string $sinkPath = null,
    ) {
    }

    /**
     * Код состояния HTTP.
     *
     * @return int код состояния
     */
    public function status(): int
    {
        return $this->status;
    }

    /**
     * Пояснительная фраза статуса.
     *
     * @return string фраза (может быть пустой)
     */
    public function reason(): string
    {
        return $this->reason;
    }

    /**
     * Заголовки ответа.
     *
     * @return Headers набор заголовков
     */
    public function headers(): Headers
    {
        return $this->headers;
    }

    /**
     * Значения заголовка, объединённые запятой.
     *
     * @param string $name имя заголовка (регистр не важен)
     *
     * @return string объединённые значения (пустая строка, если заголовка нет)
     */
    public function header(string $name): string
    {
        return $this->headers->line($name);
    }

    /**
     * Тело ответа.
     *
     * @return string тело (пустое при потоковой загрузке в файл)
     */
    public function body(): string
    {
        return $this->body;
    }

    /**
     * Тайминги выполнения.
     *
     * @return Timing тайминги
     */
    public function timing(): Timing
    {
        return $this->timing;
    }

    /**
     * Итоговый адрес после перенаправлений.
     *
     * @return string адрес (может быть пустым)
     */
    public function effectiveUrl(): string
    {
        return $this->effectiveUrl;
    }

    /**
     * Путь файла-приёмника при потоковой загрузке.
     *
     * @return string|null путь или `null`, если тело в памяти
     */
    public function sinkPath(): ?string
    {
        return $this->sinkPath;
    }

    /**
     * Разобрать тело ответа как JSON.
     *
     * @param bool $associative возвращать ли объекты как ассоциативные массивы
     *
     * @return mixed декодированное значение
     *
     * @throws JsonException если тело не является корректным JSON
     */
    public function json(bool $associative = true): mixed
    {
        try {
            return json_decode($this->body, associative: $associative, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw JsonException::decodeFailed($e->getMessage());
        }
    }

    /**
     * Успешен ли ответ (класс 2xx).
     *
     * @return bool `true`, если код в диапазоне 200–299
     */
    public function isSuccessful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    /**
     * Является ли ответ перенаправлением (класс 3xx).
     *
     * @return bool `true`, если код в диапазоне 300–399
     */
    public function isRedirect(): bool
    {
        return $this->status >= 300 && $this->status < 400;
    }

    /**
     * Является ли ответ ошибкой клиента (класс 4xx).
     *
     * @return bool `true`, если код в диапазоне 400–499
     */
    public function isClientError(): bool
    {
        return $this->status >= 400 && $this->status < 500;
    }

    /**
     * Является ли ответ ошибкой сервера (класс 5xx).
     *
     * @return bool `true`, если код >= 500
     */
    public function isServerError(): bool
    {
        return $this->status >= 500;
    }

    /**
     * Сохранить тело ответа в файл.
     *
     * @param string $path путь назначения
     *
     * @return int число записанных байт
     *
     * @throws \CloudCastle\Curl\Exception\CurlException если запись не удалась
     */
    public function saveTo(string $path): int
    {
        $written = @file_put_contents($path, $this->body);

        if ($written === false) {
            throw new Exception\CurlException(sprintf('Не удалось сохранить ответ в файл "%s".', $path));
        }

        return $written;
    }
}
