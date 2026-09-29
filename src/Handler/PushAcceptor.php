<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Handler;

use CloudCastle\Curl\Request;
use CloudCastle\Curl\Uri;

/**
 * Приём HTTP/2 server push для мульти-обмена.
 *
 * Включает мультиплексирование и колбэк push на мульти-дескрипторе и решает,
 * принимать ли очередной PUSH_PROMISE: push с источника, отличного от
 * исходного запроса (схема, хост, порт), отклоняется всегда — сервер не может
 * подсунуть ответ от имени чужого домена; остальные — по решению фильтра.
 *
 * @internal
 */
final class PushAcceptor
{
    /**
     * @var \Closure(string, array<string, string>): bool
     */
    private readonly \Closure $filter;

    /**
     * @param (callable(string, array<string, string>): bool)|null $filter решение по URL и заголовкам
     *                                                                   push-запроса (`null` — принимать все)
     */
    public function __construct(?callable $filter = null)
    {
        $this->filter = $filter === null ? static fn (): bool => true : $filter(...);
    }

    /**
     * Включить мультиплексирование и колбэк push.
     *
     * @param \CurlMultiHandle $multi мульти-дескриптор
     * @param \Closure(self, \CurlHandle, \CurlHandle, array<array-key, non-empty-string>): int $callback
     *        обработчик push: приёмник, дескрипторы исходного и проталкиваемого обменов, непустые заголовки
     */
    public function enable(\CurlMultiHandle $multi, \Closure $callback): void
    {
        curl_multi_setopt($multi, CURLMOPT_PIPELINING, CURLPIPE_MULTIPLEX);
        curl_multi_setopt(
            $multi,
            CURLMOPT_PUSHFUNCTION,
            fn (\CurlHandle $parent, \CurlHandle $pushed, array $headers): int => $callback(
                $this,
                $parent,
                $pushed,
                array_filter($headers, static fn (mixed $header): bool => is_string($header) && $header !== ''),
            ),
        );
    }

    /**
     * Решить судьбу PUSH_PROMISE.
     *
     * @param Request|null $parent исходный запрос (`null` — неизвестный обмен)
     * @param array<array-key, non-empty-string> $headers заголовки PUSH_PROMISE
     *
     * @return array{0: string, 1: ResponseAccumulator, 2: Request}|null ключ результата,
     *         накопитель и запрос принятого push или `null`, если push отклонён
     */
    public function accept(?Request $parent, array $headers): ?array
    {
        $promise = PushPromise::parse($headers);

        if (
            !$promise instanceof PushPromise
            || !$parent instanceof Request
            || $promise->origin !== $this->origin($parent->uri())
            || !($this->filter)($promise->url(), $promise->headers)
        ) {
            return null;
        }

        $request = $parent->withMethod('GET')->withUri(Uri::parse($promise->url()));

        return [
            'push:' . $promise->url(),
            new ResponseAccumulator($request->options()->maxResponseSize()),
            $request,
        ];
    }

    /**
     * Источник URI в форме `схема://хост[:порт]`.
     *
     * @param Uri $uri URI запроса
     *
     * @return string источник
     */
    private function origin(Uri $uri): string
    {
        $port = $uri->port();

        return $uri->scheme() . '://' . $uri->host() . ($port === null ? '' : ':' . $port);
    }
}
