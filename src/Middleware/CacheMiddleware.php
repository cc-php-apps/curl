<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Middleware;

use CloudCastle\Curl\Contract\MiddlewareInterface;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;
use InvalidArgumentException;
use Psr\SimpleCache\CacheInterface;

/**
 * Частный HTTP-кэш клиента (RFC 9111) поверх любого PSR-16 хранилища.
 *
 * Кэширует ответы на `GET`/`HEAD` с кодами 200, 203, 204, 300, 301, 404, 410
 * по `Cache-Control: max-age` или `Expires` (либо `$defaultTtl`, если сервер
 * срок не указал). Устаревшую запись с валидаторами (`ETag`,
 * `Last-Modified`) проверяет условным запросом: на `304 Not Modified` отдаёт
 * сохранённое тело и продлевает срок. Учитывает `no-store` и `no-cache`
 * запроса и ответа, `Vary` (включая `*`), а небезопасные методы (`POST`,
 * `PUT`, `PATCH`, `DELETE`) инвалидируют запись адреса. Потоковые ответы
 * (в файл/обработчик) не кэшируются.
 *
 * @api
 */
final class CacheMiddleware implements MiddlewareInterface
{
    /** Коды, кэшируемые по умолчанию (RFC 9110, раздел 15.1). */
    private const CACHEABLE = [200, 203, 204, 300, 301, 404, 410];

    /** @var callable(): int */
    private readonly mixed $clock;

    /**
     * @param CacheInterface $cache PSR-16 хранилище
     * @param int $defaultTtl срок жизни ответа без явных указаний сервера (0 — не кэшировать)
     * @param (callable(): int)|null $clock источник Unix-времени (для тестов)
     *
     * @throws InvalidArgumentException если срок жизни по умолчанию отрицательный
     */
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly int $defaultTtl = 0,
        ?callable $clock = null,
    ) {
        if ($defaultTtl < 0) {
            throw new InvalidArgumentException('Срок жизни ответа по умолчанию не может быть отрицательным.');
        }

        $this->clock = $clock ?? time(...);
    }

    /**
     * {@inheritDoc}
     *
     * @param callable(Request): Response $next следующий обработчик конвейера
     */
    #[\Override]
    public function process(Request $request, callable $next): Response
    {
        $key = 'cloud-castle.curl.' . sha1((string) $request->uri()->withoutUserInfo());
        $method = $request->method();

        if ($method !== 'GET' && $method !== 'HEAD') {
            $this->cache->deleteMultiple([$key . '.GET', $key . '.HEAD']);

            return $next($request);
        }

        if ($request->sink() !== null || $this->hasDirective($request->headers(), 'no-store')) {
            return $next($request);
        }

        return $this->cached($key . '.' . $method, $request, $next);
    }

    /**
     * Ответить из кэша, перепроверить устаревшую запись или сохранить новый ответ.
     *
     * @param string $key ключ записи
     * @param Request $request запрос
     * @param callable(Request): Response $next следующий обработчик конвейера
     *
     * @return Response ответ
     */
    private function cached(string $key, Request $request, callable $next): Response
    {
        $entry = $this->lookup($key, $request);
        $now = ($this->clock)();

        if ($entry !== null && $this->fresh($entry, $request, $now)) {
            return $this->restore($entry);
        }

        $response = $next($this->conditional($request, $entry));

        if ($entry !== null && $response->status() === 304) {
            $entry['expires'] = $now + $this->lifetime($response->headers(), $now);
            $this->cache->set($key, $entry);

            return $this->restore($entry);
        }

        $this->store($key, $request, $response, $now);

        return $response;
    }

    /**
     * Можно ли отдать запись без обращения к серверу.
     *
     * `no-cache` запроса или сохранённого ответа требует перепроверки даже
     * у записи с неистёкшим сроком.
     *
     * @param array{
     *     status: int,
     *     reason: string,
     *     headers: array<string, list<string>>,
     *     body: string,
     *     expires: int,
     *     vary: array<string, string>
     * } $entry запись
     * @param Request $request запрос
     * @param int $now текущее время (Unix)
     *
     * @return bool `true`, если запись свежая
     */
    private function fresh(array $entry, Request $request, int $now): bool
    {
        return $entry['expires'] > $now
            && !$this->hasDirective($request->headers(), 'no-cache')
            && !$this->hasDirective(new Headers($entry['headers']), 'no-cache');
    }

    /**
     * Найти запись, подходящую запросу по заголовкам `Vary`.
     *
     * @param string $key ключ записи
     * @param Request $request запрос
     *
     * @return array{
     *     status: int,
     *     reason: string,
     *     headers: array<string, list<string>>,
     *     body: string,
     *     expires: int,
     *     vary: array<string, string>
     * }|null запись или `null`
     */
    private function lookup(string $key, Request $request): ?array
    {
        /**
         * @var array{
         *     status: int,
         *     reason: string,
         *     headers: array<string, list<string>>,
         *     body: string,
         *     expires: int,
         *     vary: array<string, string>
         * }|null $entry
         */
        $entry = $this->cache->get($key);

        if ($entry === null) {
            return null;
        }

        foreach ($entry['vary'] as $name => $value) {
            if ($request->headers()->line($name) !== $value) {
                return null;
            }
        }

        return $entry;
    }

    /**
     * Дополнить запрос валидаторами устаревшей записи.
     *
     * @param Request $request запрос
     * @param array{
     *     status: int,
     *     reason: string,
     *     headers: array<string, list<string>>,
     *     body: string,
     *     expires: int,
     *     vary: array<string, string>
     * }|null $entry запись или `null`
     *
     * @return Request условный или исходный запрос
     */
    private function conditional(Request $request, ?array $entry): Request
    {
        if ($entry === null) {
            return $request;
        }

        $cached = new Headers($entry['headers']);
        $headers = $request->headers();

        if ($cached->has('ETag')) {
            $headers = $headers->with('If-None-Match', $cached->line('ETag'));
        }

        if ($cached->has('Last-Modified')) {
            $headers = $headers->with('If-Modified-Since', $cached->line('Last-Modified'));
        }

        return $request->withHeaders($headers);
    }

    /**
     * Сохранить ответ, если он кэшируем.
     *
     * @param string $key ключ записи
     * @param Request $request запрос
     * @param Response $response ответ
     * @param int $now текущее время
     */
    private function store(string $key, Request $request, Response $response, int $now): void
    {
        $headers = $response->headers();
        $vary = $this->varyValues($request, $headers);

        if (
            !\in_array($response->status(), self::CACHEABLE, true)
            || $vary === null
            || $this->hasDirective($headers, 'no-store')
        ) {
            return;
        }

        $lifetime = $this->lifetime($headers, $now);
        $validated = $headers->has('ETag') || $headers->has('Last-Modified');

        if ($lifetime <= 0 && !$validated) {
            return;
        }

        $this->cache->set($key, [
            'status' => $response->status(),
            'reason' => $response->reason(),
            'headers' => $headers->all(),
            'body' => $response->body(),
            'expires' => $now + $lifetime,
            'vary' => $vary,
        ]);
    }

    /**
     * Значения заголовков запроса, перечисленных в `Vary` ответа.
     *
     * @param Request $request запрос
     * @param Headers $headers заголовки ответа
     *
     * @return array<string, string>|null значения или `null` для `Vary: *`
     */
    private function varyValues(Request $request, Headers $headers): ?array
    {
        $values = [];

        foreach (explode(',', $headers->line('Vary')) as $name) {
            $name = trim($name);

            if ($name === '*') {
                return null;
            }

            $values[$name] = $request->headers()->line($name);
        }

        return $values;
    }

    /**
     * Срок свежести ответа в секундах.
     *
     * @param Headers $headers заголовки ответа
     * @param int $now текущее время
     *
     * @return int секунды свежести
     */
    private function lifetime(Headers $headers, int $now): int
    {
        if (preg_match('/(?:^|,)\s*max-age\s*=\s*"?(\d+)/i', $headers->line('Cache-Control'), $match) === 1) {
            return (int) $match[1];
        }

        $expires = strtotime($headers->line('Expires'));

        return $expires === false ? $this->defaultTtl : $expires - $now;
    }

    /**
     * Есть ли в `Cache-Control` указанная директива.
     *
     * @param Headers $headers заголовки
     * @param string $directive имя директивы
     *
     * @return bool `true`, если директива присутствует
     */
    private function hasDirective(Headers $headers, string $directive): bool
    {
        return preg_match('/(?:^|,)\s*' . $directive . '\b/i', $headers->line('Cache-Control')) === 1;
    }

    /**
     * Восстановить ответ из записи.
     *
     * @param array{
     *     status: int,
     *     reason: string,
     *     headers: array<string, list<string>>,
     *     body: string,
     *     expires: int,
     *     vary: array<string, string>
     * } $entry запись
     *
     * @return Response ответ из кэша
     */
    private function restore(array $entry): Response
    {
        return new Response($entry['status'], $entry['reason'], new Headers($entry['headers']), $entry['body']);
    }
}
