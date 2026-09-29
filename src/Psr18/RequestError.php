<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Psr18;

use CloudCastle\Curl\Exception\CurlException;
use Psr\Http\Client\RequestExceptionInterface;
use Psr\Http\Message\RequestInterface;

/**
 * Ошибка запроса PSR-18: запрос некорректен или отклонён до отправки.
 *
 * @api
 */
final class RequestError extends CurlException implements RequestExceptionInterface
{
    /**
     * @param string $message сообщение без секретов
     * @param RequestInterface $request исходный PSR-7 запрос
     * @param \Throwable|null $previous исходное исключение
     */
    public function __construct(
        string $message,
        private readonly RequestInterface $request,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, previous: $previous);
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function getRequest(): RequestInterface
    {
        return $this->request;
    }
}
