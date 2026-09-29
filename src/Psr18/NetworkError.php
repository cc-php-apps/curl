<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Psr18;

use CloudCastle\Curl\Exception\CurlException;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;

/**
 * Сетевой сбой PSR-18: запрос не удалось отправить или ответ не получен.
 *
 * @api
 */
final class NetworkError extends CurlException implements NetworkExceptionInterface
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
