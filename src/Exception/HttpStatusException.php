<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Exception;

use CloudCastle\Curl\Response;
use CloudCastle\Curl\Security\Redactor;

/**
 * Сервер ответил кодом ошибки (4xx или 5xx).
 *
 * Выбрасывается {@see Response::throwIfError()} и
 * {@see \CloudCastle\Curl\Middleware\HttpErrorMiddleware}. Сохраняет сам ответ,
 * поэтому тело ошибки (например, JSON с описанием проблемы) остаётся доступным.
 * Адрес в сообщении очищен от секретов.
 *
 * @api
 */
final class HttpStatusException extends CurlException
{
    /**
     * @param string $message сообщение без секретов
     * @param Response $response ответ с кодом ошибки
     */
    private function __construct(string $message, private readonly Response $response)
    {
        parent::__construct($message, $response->status());
    }

    /**
     * Создать исключение по ответу с кодом ошибки.
     *
     * @param Response $response ответ
     *
     * @return self исключение с описанием
     */
    public static function fromResponse(Response $response): self
    {
        $url = (new Redactor())->redactUrl($response->effectiveUrl());
        $message = sprintf('Сервер ответил ошибкой HTTP %d %s', $response->status(), $response->reason());

        return new self($url === '' ? $message . '.' : $message . ' (' . $url . ').', $response);
    }

    /**
     * Ответ с кодом ошибки.
     *
     * @return Response ответ
     */
    public function response(): Response
    {
        return $this->response;
    }

    /**
     * Ошибка ли это клиента (4xx).
     *
     * @return bool `true` для кодов 400–499
     */
    public function isClientError(): bool
    {
        return $this->response->isClientError();
    }

    /**
     * Ошибка ли это сервера (5xx).
     *
     * @return bool `true` для кодов 500 и выше
     */
    public function isServerError(): bool
    {
        return $this->response->isServerError();
    }
}
