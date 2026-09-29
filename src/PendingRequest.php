<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

use CloudCastle\Curl\Retry\Backoff;
use CloudCastle\Curl\Retry\RetryPolicy;

/**
 * Текучий конструктор запроса.
 *
 * Накапливает метод, адрес, заголовки, параметры запроса, тело, аутентификацию
 * и настройки выполнения, после чего собирает {@see Request} и отправляет его
 * через {@see Client}. Терминальные методы-глаголы (`get`, `post`, …) задают
 * метод и сразу возвращают {@see Response}.
 *
 * @api
 */
final class PendingRequest
{
    /** Метод HTTP. */
    private string $method = 'GET';

    /** Тело запроса или `null`. */
    private ?Body $body = null;

    /** Учётные данные аутентификации или `null`. */
    private ?Auth $auth = null;

    /**
     * @var array<string, scalar|array<array-key, scalar>> параметры строки запроса
     */
    private array $query = [];

    /** @var string|(callable(string): mixed)|null приёмник тела ответа */
    private mixed $sink = null;

    /** @var (callable(int, Headers): mixed)|null проверка заголовков ответа до приёма тела */
    private mixed $onHeaders = null;

    /** @var (callable(int, int, int, int): void)|null обратный вызов прогресса */
    private mixed $progress = null;

    /** Смещение докачки в байтах. */
    private int $resumeFrom = 0;

    /**
     * @param Client $client клиент, отправляющий запрос
     * @param string $url адрес запроса
     * @param RequestOptions $options настройки по умолчанию
     * @param Headers $headers заголовки по умолчанию
     */
    public function __construct(
        private readonly Client $client,
        private readonly string $url,
        private RequestOptions $options,
        private Headers $headers,
    ) {
    }

    /**
     * Задать метод HTTP.
     *
     * @param string $method метод (в любом регистре)
     *
     * @return $this этот же конструктор
     */
    public function withMethod(string $method): self
    {
        $this->method = $method;

        return $this;
    }

    /**
     * Добавить или заменить заголовок.
     *
     * @param string $name имя заголовка
     * @param string $value значение заголовка
     *
     * @return $this этот же конструктор
     */
    public function withHeader(string $name, string $value): self
    {
        $this->headers = $this->headers->with($name, $value);

        return $this;
    }

    /**
     * Добавить или заменить несколько заголовков.
     *
     * @param array<string, string|list<string>> $headers заголовки
     *
     * @return $this этот же конструктор
     */
    public function withHeaders(array $headers): self
    {
        foreach ($headers as $name => $value) {
            $this->headers = $this->headers->with($name, $value);
        }

        return $this;
    }

    /**
     * Добавить параметры строки запроса.
     *
     * @param array<string, scalar|array<array-key, scalar>> $query параметры
     *
     * @return $this этот же конструктор
     */
    public function withQuery(array $query): self
    {
        $this->query = [...$this->query, ...$query];

        return $this;
    }

    /**
     * Задать произвольное тело.
     *
     * @param Body $body тело запроса
     *
     * @return $this этот же конструктор
     */
    public function withBody(Body $body): self
    {
        $this->body = $body;

        return $this;
    }

    /**
     * Задать сырое тело.
     *
     * @param string $content содержимое
     * @param string|null $contentType значение `Content-Type`
     *
     * @return $this этот же конструктор
     */
    public function withRawBody(string $content, ?string $contentType = null): self
    {
        return $this->withBody(Body::raw($content, $contentType));
    }

    /**
     * Задать тело JSON.
     *
     * @param mixed $data кодируемые данные
     * @param int $flags флаги `json_encode`
     *
     * @return $this этот же конструктор
     */
    public function withJson(mixed $data, int $flags = 0): self
    {
        return $this->withBody(Body::json($data, $flags));
    }

    /**
     * Задать тело формы `application/x-www-form-urlencoded`.
     *
     * @param array<string, scalar|array<array-key, scalar>> $fields поля формы
     *
     * @return $this этот же конструктор
     */
    public function withForm(array $fields): self
    {
        return $this->withBody(Body::form($fields));
    }

    /**
     * Задать multipart-тело с полями и файлами.
     *
     * Значение файла — путь (строка), {@see UploadFile} (MIME-тип, имя или данные
     * из памяти) либо список таких значений для нескольких файлов в одном поле.
     *
     * @param array<string, string> $fields текстовые поля
     * @param array<string, string|UploadFile|list<string|UploadFile>> $files карта «имя поля → файл(ы)»
     *
     * @return $this этот же конструктор
     */
    public function withMultipart(array $fields = [], array $files = []): self
    {
        return $this->withBody(Body::multipart($fields, $files));
    }

    /**
     * Выгрузить файл потоком (тело — содержимое файла).
     *
     * @param string $path путь к файлу
     * @param string|null $contentType значение `Content-Type`
     *
     * @return $this этот же конструктор
     */
    public function withFile(string $path, ?string $contentType = null): self
    {
        return $this->withBody(Body::fromFile($path, $contentType));
    }

    /**
     * Задать учётные данные аутентификации.
     *
     * @param Auth $auth учётные данные
     *
     * @return $this этот же конструктор
     */
    public function withAuth(Auth $auth): self
    {
        $this->auth = $auth;

        return $this;
    }

    /**
     * Basic-аутентификация.
     *
     * @param string $username имя пользователя
     * @param string $password пароль
     *
     * @return $this этот же конструктор
     */
    public function withBasicAuth(string $username, string $password): self
    {
        return $this->withAuth(Auth::basic($username, $password));
    }

    /**
     * Digest-аутентификация.
     *
     * @param string $username имя пользователя
     * @param string $password пароль
     *
     * @return $this этот же конструктор
     */
    public function withDigestAuth(string $username, string $password): self
    {
        return $this->withAuth(Auth::digest($username, $password));
    }

    /**
     * NTLM-аутентификация.
     *
     * @param string $username имя пользователя
     * @param string $password пароль
     *
     * @return $this этот же конструктор
     */
    public function withNtlmAuth(string $username, string $password): self
    {
        return $this->withAuth(Auth::ntlm($username, $password));
    }

    /**
     * Bearer-аутентификация по токену.
     *
     * @param string $token токен доступа
     *
     * @return $this этот же конструктор
     */
    public function withBearerToken(string $token): self
    {
        return $this->withAuth(Auth::bearer($token));
    }

    /**
     * Задать таймауты запроса.
     *
     * @param float $timeout общий лимит времени в секундах
     * @param float|null $connectTimeout лимит соединения или `null`, чтобы не менять
     *
     * @return $this этот же конструктор
     */
    public function withTimeout(float $timeout, ?float $connectTimeout = null): self
    {
        $this->options = $this->options->with(timeout: $timeout, connectTimeout: $connectTimeout);

        return $this;
    }

    /**
     * Задать простую политику повторов с экспоненциальным backoff.
     *
     * @param int $times число повторов
     * @param Backoff|null $backoff расчёт паузы или `null` для значений по умолчанию
     *
     * @return $this этот же конструктор
     */
    public function withRetries(int $times, ?Backoff $backoff = null): self
    {
        $this->options = $this->options->with(retry: new RetryPolicy($times, $backoff ?? new Backoff()));

        return $this;
    }

    /**
     * Задать политику повторов целиком.
     *
     * @param RetryPolicy $policy политика повторов
     *
     * @return $this этот же конструктор
     */
    public function withRetryPolicy(RetryPolicy $policy): self
    {
        $this->options = $this->options->with(retry: $policy);

        return $this;
    }

    /**
     * Разрешить перенаправления и задать их лимит.
     *
     * @param int $max максимальное число перенаправлений
     *
     * @return $this этот же конструктор
     */
    public function withRedirects(int $max = 5): self
    {
        $this->options = $this->options->with(followRedirects: true, maxRedirects: $max);

        return $this;
    }

    /**
     * Запретить перенаправления.
     *
     * @return $this этот же конструктор
     */
    public function withoutRedirects(): self
    {
        $this->options = $this->options->with(followRedirects: false);

        return $this;
    }

    /**
     * Задать настройки TLS.
     *
     * @param Tls $tls настройки TLS
     *
     * @return $this этот же конструктор
     */
    public function withTls(Tls $tls): self
    {
        $this->options = $this->options->with(tls: $tls);

        return $this;
    }

    /**
     * Отключить проверку TLS-сертификата (небезопасно).
     *
     * @return $this этот же конструктор
     */
    public function withoutTlsVerification(): self
    {
        return $this->withTls(Tls::insecure());
    }

    /**
     * Задать прокси.
     *
     * @param Proxy $proxy настройки прокси
     *
     * @return $this этот же конструктор
     */
    public function withProxy(Proxy $proxy): self
    {
        $this->options = $this->options->with(proxy: $proxy);

        return $this;
    }

    /**
     * Задать версию протокола.
     *
     * @param HttpVersion $version версия HTTP
     *
     * @return $this этот же конструктор
     */
    public function withHttpVersion(HttpVersion $version): self
    {
        $this->options = $this->options->with(httpVersion: $version);

        return $this;
    }

    /**
     * Отключить запрос и распаковку сжатого ответа.
     *
     * @return $this этот же конструктор
     */
    public function withoutDecompression(): self
    {
        $this->options = $this->options->with(decompress: false);

        return $this;
    }

    /**
     * Разрешить обращения во внутреннюю сеть (ослабляет защиту от SSRF).
     *
     * @return $this этот же конструктор
     */
    public function withPrivateNetwork(): self
    {
        $this->options = $this->options->with(allowPrivateNetwork: true);

        return $this;
    }

    /**
     * Полностью отключить защиту от SSRF (небезопасно).
     *
     * @return $this этот же конструктор
     */
    public function withoutSsrfProtection(): self
    {
        $this->options = $this->options->with(ssrfProtection: false);

        return $this;
    }

    /**
     * Задать предел размера тела ответа.
     *
     * @param int $bytes предел в байтах
     *
     * @return $this этот же конструктор
     */
    public function withMaxResponseSize(int $bytes): self
    {
        $this->options = $this->options->with(maxResponseSize: $bytes);

        return $this;
    }

    /**
     * Принудительно выбрать версию IP.
     *
     * @param int $version константа `CURL_IPRESOLVE_*`
     *
     * @return $this этот же конструктор
     */
    public function withIpVersion(int $version): self
    {
        $this->options = $this->options->with(forceIpVersion: $version);

        return $this;
    }

    /**
     * Использовать общий пул cURL (DNS/TLS/cookie/соединения).
     *
     * @param ShareHandle $share общий пул
     *
     * @return $this этот же конструктор
     */
    public function withShare(ShareHandle $share): self
    {
        $this->options = $this->options->with(share: $share);

        return $this;
    }

    /**
     * Сохранять тело ответа в приёмник (файл или обработчик чанков).
     *
     * Обработчик чанков может вернуть `false`, чтобы отменить передачу: ответ
     * вернётся с уже полученной частью данных, без исключения. Обработчик
     * заголовков получает код состояния и заголовки итогового ответа до приёма
     * тела; возврат `false` отменяет передачу (например, если `Content-Length`
     * слишком велик или тип содержимого не подходит).
     *
     * @param string|(callable(string): mixed) $sink путь к файлу или обработчик чанков
     * @param (callable(int, Headers): mixed)|null $onHeaders проверка заголовков до приёма тела
     *
     * @return $this этот же конструктор
     */
    public function withSink(string|callable $sink, ?callable $onHeaders = null): self
    {
        $this->sink = $sink;
        $this->onHeaders = $onHeaders;

        return $this;
    }

    /**
     * Отслеживать прогресс передачи.
     *
     * @param callable(int, int, int, int): void $callback обработчик прогресса (загрузка/выгрузка)
     *
     * @return $this этот же конструктор
     */
    public function withProgress(callable $callback): self
    {
        $this->progress = $callback;

        return $this;
    }

    /**
     * Возобновить загрузку со смещения (докачка).
     *
     * @param int $offset смещение в байтах
     *
     * @return $this этот же конструктор
     */
    public function withResumeFrom(int $offset): self
    {
        $this->resumeFrom = $offset;

        return $this;
    }

    /**
     * Собрать неизменяемый запрос.
     *
     * @return Request готовый запрос
     */
    public function build(): Request
    {
        $uri = Uri::parse($this->url)->withQueryParams($this->query);

        return new Request(
            HttpMethod::normalize($this->method),
            $uri,
            $this->headers,
            $this->body,
            $this->auth,
            $this->options,
            $this->sink,
            $this->progress,
            $this->resumeFrom,
            $this->onHeaders,
        );
    }

    /**
     * Экспортировать запрос в команду `curl`.
     *
     * @param bool $redactSecrets маскировать ли секреты
     *
     * @return string команда `curl`
     */
    public function toCurlCommand(bool $redactSecrets = true): string
    {
        return (new CurlCommandExporter())->export($this->build(), $redactSecrets);
    }

    /**
     * Отправить запрос текущим методом.
     *
     * @return Response ответ
     */
    public function send(): Response
    {
        return $this->client->send($this->build());
    }

    /**
     * Выполнить запрос методом GET.
     *
     * @return Response ответ
     */
    public function get(): Response
    {
        return $this->withMethod('GET')->send();
    }

    /**
     * Выполнить запрос методом POST.
     *
     * @return Response ответ
     */
    public function post(): Response
    {
        return $this->withMethod('POST')->send();
    }

    /**
     * Выполнить запрос методом PUT.
     *
     * @return Response ответ
     */
    public function put(): Response
    {
        return $this->withMethod('PUT')->send();
    }

    /**
     * Выполнить запрос методом PATCH.
     *
     * @return Response ответ
     */
    public function patch(): Response
    {
        return $this->withMethod('PATCH')->send();
    }

    /**
     * Выполнить запрос методом DELETE.
     *
     * @return Response ответ
     */
    public function delete(): Response
    {
        return $this->withMethod('DELETE')->send();
    }

    /**
     * Выполнить запрос методом HEAD.
     *
     * @return Response ответ
     */
    public function head(): Response
    {
        return $this->withMethod('HEAD')->send();
    }

    /**
     * Выполнить запрос методом OPTIONS.
     *
     * @return Response ответ
     */
    public function options(): Response
    {
        return $this->withMethod('OPTIONS')->send();
    }
}
