<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Contract;

use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;

/**
 * Низкоуровневый обработчик, выполняющий один сетевой обмен.
 *
 * Отделяет способ доставки (cURL, заглушка в тестах) от логики клиента —
 * повторов, перенаправлений, cookie и проверок. Обработчик не должен сам
 * следовать перенаправлениям или повторять запрос: это задача middleware.
 *
 * @api
 */
interface HandlerInterface
{
    /**
     * Выполнить один запрос и вернуть ответ.
     *
     * @param Request $request исходящий запрос
     *
     * @return Response полученный ответ
     *
     * @throws \CloudCastle\Curl\Contract\CurlExceptionInterface при сетевом сбое или нарушении ограничений
     */
    public function handle(Request $request): Response;
}
