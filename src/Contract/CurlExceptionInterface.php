<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Contract;

/**
 * Общий интерфейс всех исключений пакета.
 *
 * Позволяет перехватывать любую ошибку обёртки cURL одним `catch`, не завися
 * от конкретного класса исключения.
 *
 * @api
 */
interface CurlExceptionInterface extends \Throwable
{
}
