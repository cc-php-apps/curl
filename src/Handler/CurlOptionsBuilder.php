<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Handler;

use CloudCastle\Curl\Auth;
use CloudCastle\Curl\Body;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Proxy;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\RequestOptions;
use CloudCastle\Curl\Tls;

/**
 * Преобразование запроса в массив опций cURL (`CURLOPT_*`).
 *
 * Чистое отображение без обращения к сети и без создания живых ресурсов:
 * дескрипторы, потоки выгрузки и колбэки приёма данных добавляет
 * {@see CurlHandler}. Опции сгруппированы по назначению — базовые, тело,
 * аутентификация, TLS, прокси и параметры передачи — чтобы каждый метод
 * оставался коротким и проверяемым.
 *
 * @internal
 */
final class CurlOptionsBuilder
{
    /**
     * Буфер приёма при потоковой выдаче тела: крупные фрагменты сокращают число
     * вызовов колбэка записи и ускоряют загрузку больших файлов.
     */
    private const SINK_BUFFER = 262_144;

    /**
     * Настройки выполнения, для которых закэширована постоянная часть опций.
     */
    private ?RequestOptions $cachedOptions = null;

    /**
     * Закэшированная постоянная часть опций (TLS, передача, прокси).
     *
     * @var array<int, mixed>
     */
    private array $constantOptions = [];

    /**
     * Построить опции cURL для запроса.
     *
     * Постоянная для клиента часть (TLS, таймауты, версия протокола, прокси)
     * зависит только от {@see RequestOptions} и на протяжении жизни клиента не
     * меняется, поэтому вычисляется один раз и переиспользуется — на каждый
     * запрос пересобирается лишь переменная часть (адрес, метод, заголовки, тело).
     *
     * @param Request $request исходящий запрос
     *
     * @return array<int, mixed> опции cURL
     */
    public function build(Request $request): array
    {
        $options = $this->basics($request);
        $options += $this->headerOption($request);
        $options += $this->body($request->body());
        $options += $this->auth($request->auth());
        $options += $this->constant($request->options());

        $options += $this->resume($request->resumeFrom());

        return $request->sink() === null ? $options : $options + [CURLOPT_BUFFERSIZE => self::SINK_BUFFER];
    }

    /**
     * Постоянная часть опций (TLS, передача, прокси) с кэшированием по настройкам.
     *
     * @param RequestOptions $options настройки выполнения
     *
     * @return array<int, mixed> постоянные опции
     */
    private function constant(RequestOptions $options): array
    {
        if ($options !== $this->cachedOptions) {
            $this->cachedOptions = $options;
            $this->constantOptions = $this->tls($options->tls())
                + $this->transfer($options)
                + $this->proxyOptions($options->proxy())
                + $options->tuning()->toCurlOptions();
        }

        return $this->constantOptions;
    }

    /**
     * Базовые опции: адрес, метод, отказ от автоперенаправлений и сигналов.
     *
     * @param Request $request запрос
     *
     * @return array<int, mixed> базовые опции
     */
    private function basics(Request $request): array
    {
        $options = [
            CURLOPT_URL => (string) $request->uri(),
            CURLOPT_CUSTOMREQUEST => $request->method(),
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HEADER => false,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_NOSIGNAL => true,
        ];

        if ($request->method() === 'HEAD') {
            $options[CURLOPT_NOBODY] = true;
        }

        return $options;
    }

    /**
     * Опция заголовков с учётом `Content-Type` тела и Bearer-аутентификации.
     *
     * @param Request $request запрос
     *
     * @return array<int, list<string>> опция `CURLOPT_HTTPHEADER`
     */
    private function headerOption(Request $request): array
    {
        $headers = $request->headers();
        $body = $request->body();

        if ($body->contentType() !== null && !$headers->has('Content-Type')) {
            $headers = $headers->with('Content-Type', $body->contentType());
        }

        $lines = $this->applyBearer($headers, $request->auth())->toLines();

        if (!$request->options()->tuning()->expectsContinue() && !$headers->has('Expect')) {
            $lines[] = 'Expect:';
        }

        return [CURLOPT_HTTPHEADER => $lines];
    }

    /**
     * Добавить заголовок `Authorization` для Bearer-аутентификации.
     *
     * @param Headers $headers исходные заголовки
     * @param Auth|null $auth учётные данные или `null`
     *
     * @return Headers заголовки с учётом Bearer
     */
    private function applyBearer(Headers $headers, ?Auth $auth): Headers
    {
        $value = $auth?->headerValue();

        if ($value === null || $headers->has('Authorization')) {
            return $headers;
        }

        return $headers->with('Authorization', $value);
    }

    /**
     * Опции тела запроса.
     *
     * @param Body $body тело
     *
     * @return array<int, mixed> опции тела
     */
    private function body(Body $body): array
    {
        if ($body->uploadFile() !== null) {
            return [];
        }

        $fields = $body->postFields();

        if ($fields === null) {
            return [];
        }

        return [CURLOPT_POSTFIELDS => $fields];
    }

    /**
     * Опции аутентификации на стороне cURL (Basic/Digest/NTLM).
     *
     * @param Auth|null $auth учётные данные или `null`
     *
     * @return array<int, mixed> опции аутентификации
     */
    private function auth(?Auth $auth): array
    {
        if (!$auth instanceof \CloudCastle\Curl\Auth || $auth->credentials() === null || $auth->curlMethod() === null) {
            return [];
        }

        return [
            CURLOPT_HTTPAUTH => $auth->curlMethod(),
            CURLOPT_USERPWD => $auth->credentials(),
        ];
    }

    /**
     * Опции TLS.
     *
     * @param Tls $tls настройки TLS
     *
     * @return array<int, mixed> опции TLS
     */
    private function tls(Tls $tls): array
    {
        $options = [
            CURLOPT_SSL_VERIFYPEER => $tls->verifiesPeer(),
            CURLOPT_SSL_VERIFYHOST => $tls->verifiesHost() ? 2 : 0,
        ];

        $map = [
            CURLOPT_CAINFO => $tls->caBundle(),
            CURLOPT_CAPATH => $tls->caPath(),
            CURLOPT_SSLCERT => $tls->clientCert(),
            CURLOPT_SSLKEY => $tls->clientKey(),
            CURLOPT_SSLKEYPASSWD => $tls->clientKeyPassword(),
            CURLOPT_PINNEDPUBLICKEY => $tls->pinnedPublicKey(),
            CURLOPT_SSLVERSION => $tls->sslVersion(),
        ];

        foreach ($map as $option => $value) {
            if ($value !== null) {
                $options[$option] = $value;
            }
        }

        return $options;
    }

    /**
     * Опции передачи: таймауты, версия протокола, декомпрессия, версия IP.
     *
     * @param RequestOptions $options настройки выполнения
     *
     * @return array<int, mixed> опции передачи
     */
    private function transfer(RequestOptions $options): array
    {
        $curl = [
            CURLOPT_TIMEOUT_MS => (int) round($options->timeout() * 1000.0),
            CURLOPT_CONNECTTIMEOUT_MS => (int) round($options->connectTimeout() * 1000.0),
            CURLOPT_HTTP_VERSION => $options->httpVersion()->curlValue(),
            CURLOPT_TCP_KEEPALIVE => 1,
        ];

        if ($options->decompresses()) {
            $curl[CURLOPT_ACCEPT_ENCODING] = '';
        }

        if ($options->forceIpVersion() !== null) {
            $curl[CURLOPT_IPRESOLVE] = $options->forceIpVersion();
        }

        if ($options->resolve() !== []) {
            $curl[CURLOPT_RESOLVE] = $options->resolve();
        }

        $share = $options->share();

        if ($share instanceof \CloudCastle\Curl\ShareHandle) {
            $curl[CURLOPT_SHARE] = $share->handle();
        }

        return $curl;
    }

    /**
     * Опции прокси.
     *
     * @param Proxy|null $proxy настройки прокси или `null`
     *
     * @return array<int, mixed> опции прокси
     */
    private function proxyOptions(?Proxy $proxy): array
    {
        if (!$proxy instanceof \CloudCastle\Curl\Proxy) {
            return [];
        }

        $options = [
            CURLOPT_PROXY => $proxy->url(),
            CURLOPT_HTTPPROXYTUNNEL => $proxy->tunnels(),
        ];

        if ($proxy->type() !== null) {
            $options[CURLOPT_PROXYTYPE] = $proxy->type();
        }

        if ($proxy->credentials() !== null) {
            $options[CURLOPT_PROXYUSERPWD] = $proxy->credentials();
        }

        if ($proxy->noProxy() !== null) {
            $options[CURLOPT_NOPROXY] = $proxy->noProxy();
        }

        return $options;
    }

    /**
     * Опция докачки.
     *
     * @param int $resumeFrom смещение докачки в байтах
     *
     * @return array<int, mixed> опция `CURLOPT_RESUME_FROM`
     */
    private function resume(int $resumeFrom): array
    {
        if ($resumeFrom <= 0) {
            return [];
        }

        return [CURLOPT_RESUME_FROM => $resumeFrom];
    }
}
