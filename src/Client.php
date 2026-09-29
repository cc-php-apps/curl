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
     * @param Uri|null $baseUri базовый адрес для относительных ссылок или `null`
     */
    public function __construct(
        private readonly HandlerInterface $handler = new CurlHandler(),
        private readonly MiddlewareStack $stack = new MiddlewareStack(),
        private readonly RequestOptions $options = new RequestOptions(),
        private readonly Headers $headers = new Headers(['User-Agent' => 'cloud-castle/curl']),
        private readonly ?Uri $baseUri = null,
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
            $options = $options->with(share: new ShareHandle(shareConnections: true));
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
     * Базовый адрес для относительных ссылок.
     *
     * @return Uri|null базовый адрес или `null`
     */
    public function baseUri(): ?Uri
    {
        return $this->baseUri;
    }

    /**
     * Начать построение запроса к адресу.
     *
     * Адрес может быть шаблоном RFC 6570 (`/users/{id}{?fields*}`) — тогда
     * переменные подставляются из `$variables`. Относительный адрес разрешается
     * от базового ({@see Client::withBaseUri()}).
     *
     * @param string $url адрес или шаблон адреса
     * @param array<string, scalar|array<array-key, scalar>|null> $variables переменные шаблона
     *
     * @return PendingRequest конструктор запроса
     */
    public function request(string $url, array $variables = []): PendingRequest
    {
        if ($variables !== []) {
            $url = UriTemplate::expand($url, $variables);
        }

        if ($this->baseUri instanceof Uri) {
            $url = (string) $this->baseUri->resolve($url);
        }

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
     * Отложенно выполнить запрос: обмен произойдёт при первом ожидании промиса.
     *
     * @param Request $request запрос
     *
     * @return Promise промис ответа
     */
    public function sendAsync(Request $request): Promise
    {
        return new Promise(fn (): Response => $this->send($request));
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
        return new self($this->handler, $this->stack, $options, $this->headers, $this->baseUri);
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
        return new self(
            $this->handler,
            $this->stack,
            $this->options,
            $this->headers->with($name, $value),
            $this->baseUri,
        );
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
        return new self(
            $this->handler,
            $this->stack->push($middleware),
            $this->options,
            $this->headers,
            $this->baseUri,
        );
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
        return new self($handler, $this->stack, $this->options, $this->headers, $this->baseUri);
    }

    /**
     * Копия клиента с базовым адресом: относительные ссылки в
     * {@see Client::request()} разрешаются от него по RFC 3986.
     *
     * @param string $baseUri базовый адрес (например, `https://api.example.com/v1/`)
     *
     * @return self новый клиент
     */
    public function withBaseUri(string $baseUri): self
    {
        return new self($this->handler, $this->stack, $this->options, $this->headers, Uri::parse($baseUri));
    }
}
