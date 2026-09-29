<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

use CloudCastle\Curl\Retry\RetryPolicy;

/**
 * Неизменяемые настройки выполнения запроса.
 *
 * Собирает таймауты, политику перенаправлений и повторов, параметры TLS и
 * прокси, ограничение размера ответа и защиту от SSRF. Значения по умолчанию
 * безопасны: проверка TLS включена, защита от SSRF активна, размер ответа
 * ограничен. Объект неизменяем — каждый `with*` возвращает копию.
 *
 * @api
 */
final class RequestOptions
{
    /**
     * @param float $timeout общий лимит времени запроса в секундах (0 — без лимита)
     * @param float $connectTimeout лимит установления соединения в секундах
     * @param bool $followRedirects следовать ли перенаправлениям
     * @param int $maxRedirects максимальное число перенаправлений
     * @param bool $stripAuthOnRedirect снимать ли `Authorization`/`Cookie` при смене хоста
     * @param bool $autoReferer подставлять ли заголовок `Referer` при переходе
     * @param HttpVersion $httpVersion запрашиваемая версия протокола
     * @param bool $decompress запрашивать и распаковывать ли сжатый ответ
     * @param bool $ssrfProtection включена ли защита от SSRF
     * @param bool $allowPrivateNetwork разрешены ли обращения во внутреннюю сеть
     * @param int $maxResponseSize предел размера тела ответа в байтах
     * @param RetryPolicy $retry политика повторов
     * @param Tls $tls настройки TLS
     * @param Proxy|null $proxy настройки прокси или `null`
     * @param int|null $forceIpVersion принудительная версия IP (`CURL_IPRESOLVE_*`) или `null`
     * @param ShareHandle|null $share общий пул cURL (DNS/TLS/cookie/соединения) или `null`
     * @param list<string> $resolve записи `CURLOPT_RESOLVE` (`host:port:ip`) — внутренний канал защиты от SSRF
     * @param Tuning $tuning тонкая настройка транспорта
     */
    public function __construct(
        private readonly float $timeout = 30.0,
        private readonly float $connectTimeout = 10.0,
        private readonly bool $followRedirects = true,
        private readonly int $maxRedirects = 5,
        private readonly bool $stripAuthOnRedirect = true,
        private readonly bool $autoReferer = true,
        private readonly HttpVersion $httpVersion = HttpVersion::Default,
        private readonly bool $decompress = true,
        private readonly bool $ssrfProtection = true,
        private readonly bool $allowPrivateNetwork = false,
        private readonly int $maxResponseSize = 33_554_432,
        private readonly RetryPolicy $retry = new RetryPolicy(),
        private readonly Tls $tls = new Tls(),
        private readonly ?Proxy $proxy = null,
        private readonly ?int $forceIpVersion = null,
        private readonly ?ShareHandle $share = null,
        private readonly array $resolve = [],
        private readonly Tuning $tuning = new Tuning(),
    ) {
    }

    /**
     * Общий лимит времени запроса.
     *
     * @return float секунды (0 — без лимита)
     */
    public function timeout(): float
    {
        return $this->timeout;
    }

    /**
     * Лимит установления соединения.
     *
     * @return float секунды
     */
    public function connectTimeout(): float
    {
        return $this->connectTimeout;
    }

    /**
     * Следовать ли перенаправлениям.
     *
     * @return bool `true`, если перенаправления обрабатываются
     */
    public function followsRedirects(): bool
    {
        return $this->followRedirects;
    }

    /**
     * Максимальное число перенаправлений.
     *
     * @return int лимит перенаправлений
     */
    public function maxRedirects(): int
    {
        return $this->maxRedirects;
    }

    /**
     * Снимать ли учётные данные при смене хоста в перенаправлении.
     *
     * @return bool `true`, если `Authorization`/`Cookie` снимаются
     */
    public function stripsAuthOnRedirect(): bool
    {
        return $this->stripAuthOnRedirect;
    }

    /**
     * Подставлять ли `Referer` при переходе.
     *
     * @return bool `true`, если заголовок подставляется
     */
    public function autoReferer(): bool
    {
        return $this->autoReferer;
    }

    /**
     * Запрашиваемая версия протокола.
     *
     * @return HttpVersion версия HTTP
     */
    public function httpVersion(): HttpVersion
    {
        return $this->httpVersion;
    }

    /**
     * Запрашивать и распаковывать ли сжатый ответ.
     *
     * @return bool `true`, если декомпрессия включена
     */
    public function decompresses(): bool
    {
        return $this->decompress;
    }

    /**
     * Включена ли защита от SSRF.
     *
     * @return bool `true`, если защита активна
     */
    public function ssrfProtection(): bool
    {
        return $this->ssrfProtection;
    }

    /**
     * Разрешены ли обращения во внутреннюю сеть.
     *
     * @return bool `true`, если приватные адреса допускаются
     */
    public function allowsPrivateNetwork(): bool
    {
        return $this->allowPrivateNetwork;
    }

    /**
     * Предел размера тела ответа.
     *
     * @return int размер в байтах
     */
    public function maxResponseSize(): int
    {
        return $this->maxResponseSize;
    }

    /**
     * Политика повторов.
     *
     * @return RetryPolicy политика повторов
     */
    public function retry(): RetryPolicy
    {
        return $this->retry;
    }

    /**
     * Настройки TLS.
     *
     * @return Tls настройки TLS
     */
    public function tls(): Tls
    {
        return $this->tls;
    }

    /**
     * Настройки прокси.
     *
     * @return Proxy|null настройки прокси или `null`
     */
    public function proxy(): ?Proxy
    {
        return $this->proxy;
    }

    /**
     * Принудительная версия IP (`CURL_IPRESOLVE_*`).
     *
     * @return int|null версия или `null`
     */
    public function forceIpVersion(): ?int
    {
        return $this->forceIpVersion;
    }

    /**
     * Общий пул cURL.
     *
     * @return ShareHandle|null общий пул или `null`
     */
    public function share(): ?ShareHandle
    {
        return $this->share;
    }

    /**
     * Записи фиксации адреса (`CURLOPT_RESOLVE`).
     *
     * Заполняются защитой от SSRF, чтобы cURL подключался к уже проверенному IP.
     *
     * @internal
     *
     * @return list<string> записи вида `host:port:ip`
     */
    public function resolve(): array
    {
        return $this->resolve;
    }

    /**
     * Тонкая настройка транспорта.
     *
     * @return Tuning настройка транспорта
     */
    public function tuning(): Tuning
    {
        return $this->tuning;
    }

    /**
     * Копия настроек с изменёнными полями.
     *
     * Любой параметр со значением `null` (для нескалярных — специальный маркер)
     * сохраняет текущее значение. Метод избавляет от повторения всех аргументов
     * конструктора при точечном изменении.
     *
     * @param float|null $timeout новый общий таймаут
     * @param float|null $connectTimeout новый таймаут соединения
     * @param bool|null $followRedirects новый флаг перенаправлений
     * @param int|null $maxRedirects новый лимит перенаправлений
     * @param bool|null $stripAuthOnRedirect новый флаг снятия учётных данных
     * @param bool|null $autoReferer новый флаг `Referer`
     * @param HttpVersion|null $httpVersion новая версия протокола
     * @param bool|null $decompress новый флаг декомпрессии
     * @param bool|null $ssrfProtection новый флаг защиты от SSRF
     * @param bool|null $allowPrivateNetwork новый флаг приватной сети
     * @param int|null $maxResponseSize новый предел размера ответа
     * @param RetryPolicy|null $retry новая политика повторов
     * @param Tls|null $tls новые настройки TLS
     * @param Proxy|null $proxy новые настройки прокси
     * @param bool $clearProxy убрать ли прокси (при `true` `$proxy` игнорируется)
     * @param int|null $forceIpVersion новая версия IP
     * @param ShareHandle|null $share новый общий пул cURL
     * @param list<string>|null $resolve новые записи `CURLOPT_RESOLVE`
     * @param Tuning|null $tuning новая тонкая настройка транспорта
     *
     * @return self новый экземпляр настроек
     */
    public function with(
        ?float $timeout = null,
        ?float $connectTimeout = null,
        ?bool $followRedirects = null,
        ?int $maxRedirects = null,
        ?bool $stripAuthOnRedirect = null,
        ?bool $autoReferer = null,
        ?HttpVersion $httpVersion = null,
        ?bool $decompress = null,
        ?bool $ssrfProtection = null,
        ?bool $allowPrivateNetwork = null,
        ?int $maxResponseSize = null,
        ?RetryPolicy $retry = null,
        ?Tls $tls = null,
        ?Proxy $proxy = null,
        bool $clearProxy = false,
        ?int $forceIpVersion = null,
        ?ShareHandle $share = null,
        ?array $resolve = null,
        ?Tuning $tuning = null,
    ): self {
        return new self(
            $timeout ?? $this->timeout,
            $connectTimeout ?? $this->connectTimeout,
            $followRedirects ?? $this->followRedirects,
            $maxRedirects ?? $this->maxRedirects,
            $stripAuthOnRedirect ?? $this->stripAuthOnRedirect,
            $autoReferer ?? $this->autoReferer,
            $httpVersion ?? $this->httpVersion,
            $decompress ?? $this->decompress,
            $ssrfProtection ?? $this->ssrfProtection,
            $allowPrivateNetwork ?? $this->allowPrivateNetwork,
            $maxResponseSize ?? $this->maxResponseSize,
            $retry ?? $this->retry,
            $tls ?? $this->tls,
            $clearProxy ? null : ($proxy ?? $this->proxy),
            $forceIpVersion ?? $this->forceIpVersion,
            $share ?? $this->share,
            $resolve ?? $this->resolve,
            $tuning ?? $this->tuning,
        );
    }
}
