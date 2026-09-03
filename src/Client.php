<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

use CloudCastle\Curl\Contract\HandlerInterface;
use CloudCastle\Curl\Contract\MiddlewareInterface;
use CloudCastle\Curl\Cookie\CookieJar;
use CloudCastle\Curl\Handler\CurlHandler;
use CloudCastle\Curl\Middleware\CookieMiddleware;
use CloudCastle\Curl\Middleware\RedirectMiddleware;
use CloudCastle\Curl\Middleware\RetryMiddleware;
use CloudCastle\Curl\Middleware\SsrfMiddleware;

/**
 * Настраиваемый HTTP-клиент — точка входа пакета.
 *
 * Оборачивает обработчик конвейером middleware (повторы → перенаправления →
 * пользовательские звенья → защита от SSRF) и выполняет запросы. Значения по
 * умолчанию безопасны. Экземпляр неизменяем: методы `with*` возвращают копию,
 * поэтому один базовый клиент можно безопасно донастраивать под задачу.
 *
 * @api
 */
final class Client
{
    /**
     * Собранный конвейер, вычисляемый один раз на экземпляр.
     *
     * @var \Closure(Request): Response
     */
    private readonly \Closure $pipeline;

    /**
     * @param HandlerInterface $handler завершающий обработчик обмена
     * @param MiddlewareStack $stack конвейер middleware
     * @param RequestOptions $options настройки выполнения по умолчанию
     * @param Headers $headers заголовки по умолчанию
     */
    public function __construct(
        private readonly HandlerInterface $handler = new CurlHandler(),
        private readonly MiddlewareStack $stack = new MiddlewareStack(),
        private readonly RequestOptions $options = new RequestOptions(),
        private readonly Headers $headers = new Headers(['User-Agent' => 'cloud-castle/curl']),
    ) {
        $this->pipeline = $stack->resolve($handler);
    }

    /**
     * Создать клиент со стандартным конвейером (повторы, перенаправления, SSRF).
     *
     * @param RequestOptions|null $options настройки по умолчанию или `null`
     * @param MiddlewareInterface ...$middleware дополнительные звенья (перед защитой от SSRF)
     *
     * @return self настроенный клиент
     */
    public static function create(?RequestOptions $options = null, MiddlewareInterface ...$middleware): self
    {
        $stack = new MiddlewareStack(
            new RetryMiddleware(),
            new RedirectMiddleware(),
            ...$middleware,
            ...[new SsrfMiddleware()],
        );

        $options ??= new RequestOptions();

        if (!$options->share() instanceof ShareHandle) {
            $options = $options->with(share: new ShareHandle());
        }

        return new self(new CurlHandler(), $stack, $options);
    }

    /**
     * Настройки выполнения по умолчанию.
     *
     * @return RequestOptions настройки
     */
    public function options(): RequestOptions
    {
        return $this->options;
    }

    /**
     * Заголовки по умолчанию.
     *
     * @return Headers заголовки
     */
    public function headers(): Headers
    {
        return $this->headers;
    }

    /**
     * Начать построение запроса к адресу.
     *
     * @param string $url адрес запроса
     *
     * @return PendingRequest конструктор запроса
     */
    public function request(string $url): PendingRequest
    {
        return new PendingRequest($this, $url, $this->options, $this->headers);
    }

    /**
     * Выполнить готовый запрос через конвейер.
     *
     * @param Request $request запрос
     *
     * @return Response ответ
     */
    public function send(Request $request): Response
    {
        return ($this->pipeline)($request);
    }

    /**
     * Создать пул для параллельного выполнения запросов.
     *
     * @param int $concurrency максимум одновременных запросов
     *
     * @return Pool пул запросов
     */
    public function pool(int $concurrency = 10): Pool
    {
        return new Pool($concurrency);
    }

    /**
     * Копия клиента с другими настройками по умолчанию.
     *
     * @param RequestOptions $options новые настройки
     *
     * @return self новый клиент
     */
    public function withOptions(RequestOptions $options): self
    {
        return new self($this->handler, $this->stack, $options, $this->headers);
    }

    /**
     * Копия клиента с добавленным заголовком по умолчанию.
     *
     * @param string $name имя заголовка
     * @param string $value значение заголовка
     *
     * @return self новый клиент
     */
    public function withDefaultHeader(string $name, string $value): self
    {
        return new self($this->handler, $this->stack, $this->options, $this->headers->with($name, $value));
    }

    /**
     * Копия клиента с добавленным внутренним звеном конвейера.
     *
     * @param MiddlewareInterface $middleware добавляемое звено
     *
     * @return self новый клиент
     */
    public function withMiddleware(MiddlewareInterface $middleware): self
    {
        return new self($this->handler, $this->stack->push($middleware), $this->options, $this->headers);
    }

    /**
     * Копия клиента с включённой поддержкой cookie на базе хранилища.
     *
     * @param CookieJar $jar хранилище cookie
     *
     * @return self новый клиент
     */
    public function withCookieJar(CookieJar $jar): self
    {
        return $this->withMiddleware(new CookieMiddleware($jar));
    }

    /**
     * Копия клиента с другим обработчиком (например, {@see \CloudCastle\Curl\Handler\MockHandler}).
     *
     * @param HandlerInterface $handler новый обработчик
     *
     * @return self новый клиент
     */
    public function withHandler(HandlerInterface $handler): self
    {
        return new self($handler, $this->stack, $this->options, $this->headers);
    }
}
