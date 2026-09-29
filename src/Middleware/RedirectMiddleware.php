<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Middleware;

use CloudCastle\Curl\Body;
use CloudCastle\Curl\Contract\MiddlewareInterface;
use CloudCastle\Curl\Exception\TooManyRedirectsException;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Uri;

/**
 * Следование перенаправлениям с повторной проверкой безопасности.
 *
 * Проходит цепочку ответов 3xx до лимита, разрешая `Location` по RFC 3986.
 * Методы 301/302/303 для небезопасных методов переводятся в `GET` со сбросом
 * тела; 307/308 сохраняют метод и тело. При смене хоста снимаются заголовки
 * `Authorization`/`Cookie` и учётные данные. Каждый хоп повторно проходит
 * внутренние звенья (SSRF, cookie), так как выполняется через `$next`.
 *
 * @api
 */
final class RedirectMiddleware implements MiddlewareInterface
{
    /** @var (callable(Request, Response, Uri): mixed)|null */
    private readonly mixed $onRedirect;

    /**
     * @param bool $strict строгий режим RFC 9110: 301/302 сохраняют метод и тело (в GET переводит только 303)
     * @param (callable(Request, Response, Uri): mixed)|null $onRedirect колбэк каждого перехода (запрос, ответ, цель)
     */
    public function __construct(private readonly bool $strict = false, ?callable $onRedirect = null)
    {
        $this->onRedirect = $onRedirect;
    }

    /**
     * {@inheritDoc}
     *
     * @param callable(Request): Response $next следующий обработчик конвейера
     */
    #[\Override]
    public function process(Request $request, callable $next): Response
    {
        $options = $request->options();
        $remaining = $options->maxRedirects();
        $current = $request;
        $history = [];

        while (true) {
            $response = $next($current);
            $location = $response->header('Location');

            if (!$options->followsRedirects() || !$response->isRedirect() || $location === '') {
                return $history === [] ? $response : $response->withRedirects($history);
            }

            if ($remaining <= 0) {
                throw TooManyRedirectsException::limitReached($options->maxRedirects(), (string) $current->uri());
            }

            --$remaining;
            $target = $this->redirect($current, $response->status(), $location);
            $history[] = (string) $target->uri();

            if ($this->onRedirect !== null) {
                ($this->onRedirect)($current, $response, $target->uri());
            }

            $current = $target;
        }
    }

    /**
     * Построить запрос следующего хопа.
     *
     * @param Request $request текущий запрос
     * @param int $status код ответа-перенаправления
     * @param string $location значение заголовка `Location`
     *
     * @return Request запрос к цели перенаправления
     */
    private function redirect(Request $request, int $status, string $location): Request
    {
        $target = $request->uri()->resolve($location);
        $crossHost = $target->host() !== $request->uri()->host();
        $next = $request->withUri($target);

        $next = $this->changeMethod($next, $request, $status);
        $next = $this->applyReferer($next, $request);

        if ($crossHost && $request->options()->stripsAuthOnRedirect()) {
            return $this->stripCredentials($next);
        }

        return $next;
    }

    /**
     * Перевести небезопасный метод в GET для статусов 301/302/303.
     *
     * @param Request $next строящийся запрос
     * @param Request $original исходный запрос
     * @param int $status код ответа-перенаправления
     *
     * @return Request запрос с учётом смены метода
     */
    private function changeMethod(Request $next, Request $original, int $status): Request
    {
        $method = $original->method();
        $statuses = $this->strict ? [303] : [301, 302, 303];
        $downgrades = \in_array($status, $statuses, true) && $method !== 'GET' && $method !== 'HEAD';

        if (!$downgrades) {
            return $next;
        }

        $headers = $next->headers()->without('Content-Type')->without('Content-Length');

        return $next->withMethod('GET')->withBody(Body::none())->withHeaders($headers);
    }

    /**
     * Подставить заголовок `Referer`, если это включено.
     *
     * @param Request $next строящийся запрос
     * @param Request $original исходный запрос
     *
     * @return Request запрос с учётом `Referer`
     */
    private function applyReferer(Request $next, Request $original): Request
    {
        if (!$original->options()->autoReferer()) {
            return $next;
        }

        $referer = (string) $original->uri()->withoutUserInfo();

        return $next->withHeaders($next->headers()->with('Referer', $referer));
    }

    /**
     * Снять учётные данные при смене хоста.
     *
     * @param Request $next строящийся запрос
     *
     * @return Request запрос без `Authorization`/`Cookie` и учётных данных
     */
    private function stripCredentials(Request $next): Request
    {
        $headers = $next->headers()->without('Authorization')->without('Cookie');

        return $next->withHeaders($headers)->withoutAuth()->withUri($next->uri()->withoutUserInfo());
    }
}
