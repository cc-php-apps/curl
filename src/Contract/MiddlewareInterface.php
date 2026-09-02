<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Contract;

use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;

/**
 * Звено конвейера обработки запроса.
 *
 * Каждое звено оборачивает следующий обработчик: получает запрос, при желании
 * изменяет его, вызывает `$next` и, получив ответ, может его дополнить. Так
 * реализуются повторы, перенаправления, применение cookie и журналирование без
 * изменения транспорта.
 *
 * @api
 */
interface MiddlewareInterface
{
    /**
     * Обработать запрос, передав управление дальше по конвейеру.
     *
     * @param Request $request входящий запрос
     * @param callable(Request): Response $next следующий обработчик конвейера
     *
     * @return Response полученный ответ
     */
    public function process(Request $request, callable $next): Response;
}
