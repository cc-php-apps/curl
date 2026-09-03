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
     * Построить опции cURL для запроса.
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
        $options += $this->tls($request->options()->tls());
        $options += $this->transfer($request->options());
        $options += $this->proxyOptions($request->options()->proxy());

        return $options + $this->resume($request->resumeFrom());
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

        $headers = $this->applyBearer($headers, $request->auth());

        return [CURLOPT_HTTPHEADER => $headers->toLines()];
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
