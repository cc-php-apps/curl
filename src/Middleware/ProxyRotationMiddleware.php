<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Middleware;

use CloudCastle\Curl\Contract\MiddlewareInterface;
use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\Proxy;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;
use InvalidArgumentException;

/**
 * Ротация прокси по кругу с переключением на следующий при сетевом сбое.
 *
 * Каждый запрос уходит через очередной прокси списка (round-robin). При
 * включённом `$failover` сетевой сбой (недоступный прокси, обрыв соединения)
 * приводит к повтору через следующий прокси, пока список не будет исчерпан;
 * ошибки прикладного уровня (HTTP-ответы) не переключают прокси.
 *
 * @api
 */
final class ProxyRotationMiddleware implements MiddlewareInterface
{
    /** Индекс следующего прокси. */
    private int $cursor = 0;

    /**
     * @param list<Proxy> $proxies список прокси
     * @param bool $failover переключаться ли на следующий прокси при сетевом сбое
     *
     * @throws InvalidArgumentException если список пуст
     */
    public function __construct(private readonly array $proxies, private readonly bool $failover = true)
    {
        if ($proxies === []) {
            throw new InvalidArgumentException('Список прокси для ротации не может быть пустым.');
        }
    }

    /**
     * {@inheritDoc}
     *
     * @param callable(Request): Response $next следующий обработчик конвейера
     *
     * @throws NetworkException если все доступные попытки завершились сетевым сбоем
     */
    #[\Override]
    public function process(Request $request, callable $next): Response
    {
        $attempts = $this->failover ? \count($this->proxies) : 1;

        while (true) {
            $proxy = $this->proxies[$this->cursor % \count($this->proxies)];
            ++$this->cursor;

            try {
                return $next($request->withOptions($request->options()->with(proxy: $proxy)));
            } catch (NetworkException $e) {
                if (--$attempts === 0) {
                    throw $e;
                }
            }
        }
    }
}
