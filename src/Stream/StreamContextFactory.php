<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Stream;

use CloudCastle\Curl\Auth;
use CloudCastle\Curl\Exception\RequestException;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\HttpVersion;
use CloudCastle\Curl\Proxy;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Tls;

/**
 * Перевод запроса в адрес и опции контекста потоковой обёртки `http`.
 *
 * Сохраняет гарантии безопасности cURL-транспорта: проверка TLS включена по
 * умолчанию, перенаправления обёрткой не выполняются (ими управляет middleware
 * с проверкой SSRF на каждом хопе), адрес, проверенный защитой от SSRF,
 * фиксируется — соединение идёт на IP, а имя передаётся в `Host` и SNI.
 * Возможности, которые обёртка выполнить не может безопасно (SOCKS, Digest,
 * NTLM, пиннинг ключа), отклоняются явно, а не молча игнорируются.
 *
 * @internal
 */
final class StreamContextFactory
{
    /**
     * Фабрика кодировщиков multipart.
     *
     * @var \Closure(): MultipartEncoder
     */
    private readonly \Closure $encoders;

    /**
     * @param (\Closure(): MultipartEncoder)|null $encoders фабрика кодировщиков multipart (`null` — случайная граница)
     */
    public function __construct(?\Closure $encoders = null)
    {
        $this->encoders = $encoders ?? MultipartEncoder::random(...);
    }

    /**
     * Построить адрес подключения и опции контекста.
     *
     * @param Request $request запрос
     *
     * @return array{string, array{http: array<string, mixed>, ssl: array<string, mixed>}} адрес и опции
     *
     * @throws RequestException если запрос требует неподдерживаемой возможности
     */
    public function create(Request $request): array
    {
        $options = $request->options();
        $uri = $request->uri();
        $headers = $request->headers();
        [$content, $headers] = $this->body($request, $headers);
        $headers = $this->auth($request->auth(), $headers);
        $ssl = $this->tls($options->tls(), $uri->host());
        [$url, $headers] = $this->pin($request, $headers);
        [$proxy, $proxyHeaders] = $this->proxy($options->proxy(), $uri->host());

        $http = [
            'method' => $request->method(),
            'header' => array_merge($headers->toLines(), $proxyHeaders),
            'content' => $content,
            'follow_location' => 0,
            'max_redirects' => 1,
            'ignore_errors' => true,
            'protocol_version' => $options->httpVersion() === HttpVersion::Http10 ? 1.0 : 1.1,
        ];

        if ($options->timeout() > 0.0) {
            $http['timeout'] = $options->timeout();
        }

        return [$url, ['http' => $http + $proxy, 'ssl' => $ssl]];
    }

    /**
     * Тело запроса и заголовки с его `Content-Type`.
     *
     * @param Request $request запрос
     * @param Headers $headers заголовки
     *
     * @return array{string, Headers} тело и заголовки
     *
     * @throws RequestException если файл выгрузки не читается
     */
    private function body(Request $request, Headers $headers): array
    {
        $body = $request->body();
        $fields = $body->postFields();
        $type = $body->contentType();

        if (\is_array($fields)) {
            $encoder = ($this->encoders)();
            $fields = $encoder->encode($fields);
            $type = $encoder->contentType();
        }

        $path = $body->uploadFile();

        if ($path !== null) {
            $fields = @file_get_contents($path);

            if ($fields === false) {
                throw RequestException::unreadableUploadFile($path);
            }
        }

        if ($type !== null && !$headers->has('Content-Type')) {
            $headers = $headers->with('Content-Type', $type);
        }

        return [$fields ?? '', $headers];
    }

    /**
     * Заголовок `Authorization` для Basic и Bearer.
     *
     * @param Auth|null $auth учётные данные
     * @param Headers $headers заголовки
     *
     * @return Headers заголовки с авторизацией
     *
     * @throws RequestException для Digest и NTLM
     */
    private function auth(?Auth $auth, Headers $headers): Headers
    {
        if (!$auth instanceof Auth || $headers->has('Authorization')) {
            return $headers;
        }

        $bearer = $auth->headerValue();

        if ($bearer !== null) {
            return $headers->with('Authorization', $bearer);
        }

        $credentials = $auth->credentials();

        if ($auth->curlMethod() !== CURLAUTH_BASIC || $credentials === null) {
            throw new RequestException('Потоковый транспорт поддерживает только Basic и Bearer аутентификацию.');
        }

        return $headers->with('Authorization', 'Basic ' . base64_encode($credentials));
    }

    /**
     * Опции TLS.
     *
     * @param Tls $tls настройки TLS
     * @param string $host имя сервера для проверки сертификата и SNI
     *
     * @return array<string, mixed> опции контекста `ssl`
     *
     * @throws RequestException если задан пиннинг открытого ключа
     */
    private function tls(Tls $tls, string $host): array
    {
        if ($tls->pinnedPublicKey() !== null) {
            throw new RequestException('Потоковый транспорт не поддерживает пиннинг открытого ключа.');
        }

        $ssl = [
            'verify_peer' => $tls->verifiesPeer(),
            'verify_peer_name' => $tls->verifiesHost(),
            'allow_self_signed' => false,
            'peer_name' => $host,
            'SNI_enabled' => true,
        ];

        $map = [
            'cafile' => $tls->caBundle(),
            'capath' => $tls->caPath(),
            'local_cert' => $tls->clientCert(),
            'local_pk' => $tls->clientKey(),
            'passphrase' => $tls->clientKeyPassword(),
        ];

        return $ssl + array_filter($map, static fn (?string $value): bool => $value !== null);
    }

    /**
     * Зафиксировать подключение на адресе, проверенном защитой от SSRF.
     *
     * @param Request $request запрос
     * @param Headers $headers заголовки
     *
     * @return array{string, Headers} адрес подключения и заголовки
     */
    private function pin(Request $request, Headers $headers): array
    {
        $uri = $request->uri();
        $prefix = $uri->host() . ':' . $uri->effectivePort() . ':';

        foreach ($request->options()->resolve() as $entry) {
            if (str_starts_with($entry, $prefix)) {
                $address = explode(',', substr($entry, \strlen($prefix)))[0];
                $address = str_contains($address, ':') ? '[' . $address . ']' : $address;
                $url = $uri->scheme() . '://' . $address . ':' . $uri->effectivePort() . $this->target((string) $uri);

                return [$url, $headers->has('Host') ? $headers : $headers->with('Host', $this->hostHeader($request))];
            }
        }

        return [(string) $uri, $headers];
    }

    /**
     * Путь с запросом из полного адреса (без фрагмента).
     *
     * @param string $url полный адрес
     *
     * @return string путь и строка запроса
     */
    private function target(string $url): string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $query = parse_url($url, PHP_URL_QUERY);

        return ($path === '' ? '/' : $path) . (\is_string($query) ? '?' . $query : '');
    }

    /**
     * Значение заголовка `Host` исходного адреса.
     *
     * @param Request $request запрос
     *
     * @return string хост и нестандартный порт
     */
    private function hostHeader(Request $request): string
    {
        $uri = $request->uri();
        $port = $uri->port();

        return $port === null ? $uri->host() : $uri->host() . ':' . $port;
    }

    /**
     * Опции HTTP-прокси.
     *
     * @param Proxy|null $proxy настройки прокси
     * @param string $host хост назначения
     *
     * @return array{array<string, mixed>, list<string>} опции контекста `http` и заголовки для прокси
     *
     * @throws RequestException для SOCKS-прокси
     */
    private function proxy(?Proxy $proxy, string $host): array
    {
        if (!$proxy instanceof Proxy || $this->bypasses($proxy->noProxy(), $host)) {
            return [[], []];
        }

        if (!\in_array($proxy->type(), [null, CURLPROXY_HTTP], true)) {
            throw new RequestException('Потоковый транспорт поддерживает только HTTP-прокси.');
        }

        $url = $proxy->url();
        $scheme = strpos($url, '://');
        $address = $scheme === false ? $url : substr($url, $scheme + 3);
        $credentials = $proxy->credentials();

        return [
            ['proxy' => 'tcp://' . $address, 'request_fulluri' => true],
            $credentials === null ? [] : ['Proxy-Authorization: Basic ' . base64_encode($credentials)],
        ];
    }

    /**
     * Идёт ли хост в обход прокси по списку `noProxy`.
     *
     * @param string|null $noProxy хосты через запятую, `*` — все
     * @param string $host хост назначения
     *
     * @return bool `true`, если прокси не используется
     */
    private function bypasses(?string $noProxy, string $host): bool
    {
        foreach (explode(',', (string) $noProxy) as $pattern) {
            $pattern = ltrim(trim($pattern), '.');

            if ($pattern !== '' && ($pattern === '*' || $host === $pattern || str_ends_with($host, '.' . $pattern))) {
                return true;
            }
        }

        return false;
    }
}
