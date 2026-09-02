<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Exception;

use CloudCastle\Curl\Contract\CurlExceptionInterface;

/**
 * Базовое исключение пакета.
 *
 * От него наследуются все ошибки обёртки cURL. Сообщения формируются так, чтобы
 * не раскрывать секреты (заголовки авторизации, cookie, токены), — за это
 * отвечают именованные конструкторы наследников совместно с
 * {@see \CloudCastle\Curl\Security\Redactor}.
 *
 * @api
 */
class CurlException extends \RuntimeException implements CurlExceptionInterface
{
}
