<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

use CloudCastle\Curl\Security\Redactor;
use CURLFile;
use CURLStringFile;

/**
 * Экспорт запроса в исполняемую команду `curl` (аналог «Copy as cURL»).
 *
 * Полезно для отладки и воспроизведения запроса в терминале. По умолчанию
 * секреты (значения чувствительных заголовков, пароли, учётные данные в URL)
 * маскируются; передайте `redactSecrets: false`, чтобы получить команду с
 * реальными значениями (осторожно с логами).
 *
 * @api
 */
final class CurlCommandExporter
{
    /**
     * @param Redactor $redactor редактор секретов
     */
    public function __construct(private readonly Redactor $redactor = new Redactor())
    {
    }

    /**
     * Построить команду `curl` для запроса.
     *
     * @param Request $request экспортируемый запрос
     * @param bool $redactSecrets маскировать ли секреты
     *
     * @return string однострочная команда `curl`
     */
    public function export(Request $request, bool $redactSecrets = true): string
    {
        $args = ['curl'];

        if ($request->method() !== 'GET') {
            $args[] = '-X ' . $request->method();
        }

        $args = [...$args, ...$this->headerArgs($request, $redactSecrets)];
        $args = [...$args, ...$this->authArgs($request, $redactSecrets)];
        $args = [...$args, ...$this->bodyArgs($request, $redactSecrets)];
        $args = [...$args, ...$this->optionArgs($request)];
        $args[] = $this->escape($this->url($request, $redactSecrets));

        return implode(' ', $args);
    }

    /**
     * Аргументы заголовков.
     *
     * @param Request $request запрос
     * @param bool $redactSecrets маскировать ли секреты
     *
     * @return list<string> аргументы `-H`
     */
    private function headerArgs(Request $request, bool $redactSecrets): array
    {
        $args = [];
        $body = $request->body();
        $headers = $request->headers();

        if ($body->contentType() !== null && !$headers->has('Content-Type')) {
            $headers = $headers->with('Content-Type', $body->contentType());
        }

        foreach ($headers->all() as $name => $values) {
            foreach ($values as $value) {
                $shown = $redactSecrets ? $this->redactor->redactHeaderValue($name, $value) : $value;
                $args[] = '-H ' . $this->escape($name . ': ' . $shown);
            }
        }

        return $args;
    }

    /**
     * Аргументы аутентификации.
     *
     * @param Request $request запрос
     * @param bool $redactSecrets маскировать ли секреты
     *
     * @return list<string> аргументы `-u` или `-H` для Bearer
     */
    private function authArgs(Request $request, bool $redactSecrets): array
    {
        $auth = $request->auth();

        if (!$auth instanceof Auth) {
            return [];
        }

        $credentials = $auth->credentials();

        if ($credentials === null) {
            $value = $redactSecrets ? 'Bearer ' . Redactor::MASK : ($auth->headerValue() ?? '');

            return ['-H ' . $this->escape('Authorization: ' . $value)];
        }

        $shown = $redactSecrets ? $this->maskCredentials($credentials) : $credentials;

        return ['-u ' . $this->escape($shown)];
    }

    /**
     * Аргументы тела запроса.
     *
     * @param Request $request запрос
     * @param bool $redactSecrets маскировать ли секреты
     *
     * @return list<string> аргументы тела
     */
    private function bodyArgs(Request $request, bool $redactSecrets): array
    {
        $body = $request->body();

        if ($body->uploadFile() !== null) {
            return ['--upload-file ' . $this->escape($body->uploadFile())];
        }

        $fields = $body->postFields();

        if ($fields === null) {
            return [];
        }

        if (\is_array($fields)) {
            return $this->multipartArgs($fields);
        }

        $shown = $redactSecrets ? $this->redactor->redactString($fields) : $fields;

        return ['--data ' . $this->escape($shown)];
    }

    /**
     * Аргументы multipart-полей.
     *
     * @param array<string, string|CURLFile|CURLStringFile> $fields поля multipart
     *
     * @return list<string> аргументы `-F`
     */
    private function multipartArgs(array $fields): array
    {
        $args = [];

        foreach ($fields as $name => $value) {
            $pair = match (true) {
                $value instanceof CURLFile => $name . '=@' . $value->getFilename(),
                $value instanceof CURLStringFile => $name . '=@' . $value->postname,
                default => $name . '=' . $value,
            };
            $args[] = '-F ' . $this->escape($pair);
        }

        return $args;
    }

    /**
     * Аргументы прочих настроек (TLS, перенаправления, сжатие, прокси, версия, таймауты).
     *
     * @param Request $request запрос
     *
     * @return list<string> аргументы настроек
     */
    private function optionArgs(Request $request): array
    {
        $options = $request->options();
        $args = [];

        if (!$options->tls()->verifiesPeer()) {
            $args[] = '-k';
        }

        if ($options->followsRedirects()) {
            $args[] = '-L';
            $args[] = '--max-redirs ' . $options->maxRedirects();
        }

        if ($options->decompresses()) {
            $args[] = '--compressed';
        }

        if ($options->proxy() instanceof \CloudCastle\Curl\Proxy) {
            $args[] = '-x ' . $this->escape($options->proxy()->url());
        }

        $version = $this->versionFlag($options->httpVersion());

        if ($version !== null) {
            $args[] = $version;
        }

        $args[] = '--connect-timeout ' . $this->seconds($options->connectTimeout());
        $args[] = '--max-time ' . $this->seconds($options->timeout());

        return $args;
    }

    /**
     * Флаг версии протокола для `curl`.
     *
     * @param HttpVersion $version версия протокола
     *
     * @return string|null флаг или `null` для версии по умолчанию
     */
    private function versionFlag(HttpVersion $version): ?string
    {
        return match ($version) {
            HttpVersion::Http10 => '--http1.0',
            HttpVersion::Http11 => '--http1.1',
            HttpVersion::Http2, HttpVersion::Http2PriorKnowledge => '--http2',
            HttpVersion::Http3 => '--http3',
            HttpVersion::Default => null,
        };
    }

    /**
     * Итоговый URL (с маскированием учётных данных при необходимости).
     *
     * @param Request $request запрос
     * @param bool $redactSecrets маскировать ли секреты
     *
     * @return string URL для команды
     */
    private function url(Request $request, bool $redactSecrets): string
    {
        $url = (string) $request->uri();

        return $redactSecrets ? $this->redactor->redactUrl($url) : $url;
    }

    /**
     * Замаскировать пароль в строке учётных данных `user:pass`.
     *
     * @param string $credentials строка `user:pass`
     *
     * @return string строка с замаскированным паролем
     */
    private function maskCredentials(string $credentials): string
    {
        $username = explode(':', $credentials)[0];

        return $username . ':' . Redactor::MASK;
    }

    /**
     * Отформатировать секунды без лишних нулей.
     *
     * @param float $seconds значение в секундах
     *
     * @return string строковое представление
     */
    private function seconds(float $seconds): string
    {
        return rtrim(rtrim(sprintf('%.3f', $seconds), '0'), '.');
    }

    /**
     * Экранировать аргумент для командной оболочки (одинарные кавычки).
     *
     * @param string $value значение аргумента
     *
     * @return string экранированное значение
     */
    private function escape(string $value): string
    {
        return "'" . str_replace("'", "'\\''", $value) . "'";
    }
}
