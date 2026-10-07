<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

use CloudCastle\Curl\Exception\RequestException;

/**
 * Тонкая настройка транспорта.
 *
 * Параметры, которые нужны реже основных: привязка к сетевому интерфейсу,
 * таймаут простоя (обрыв «зависшей» передачи), управление `Expect: 100-continue`,
 * ограничение скорости приёма/передачи, отладочный журнал cURL (сырой поток или
 * {@see VerboseLog} с маскированием секретов), сбор цепочки
 * сертификатов сервера, задержка перед отправкой и произвольные опции cURL.
 * Произвольные опции не могут переопределить критичные для безопасности
 * настройки (проверку TLS, перенаправления, адрес, фиксацию DNS и колбэки
 * приёма данных) — такая попытка отклоняется исключением.
 *
 * @api
 */
final class Tuning
{
    /**
     * Опции, которыми управляет сам пакет: их переопределение ослабило бы
     * защиту (TLS, SSRF, лимит размера) или сломало бы приём ответа.
     */
    private const PROTECTED_OPTIONS = [
        CURLOPT_URL,
        CURLOPT_SSL_VERIFYPEER,
        CURLOPT_SSL_VERIFYHOST,
        CURLOPT_FOLLOWLOCATION,
        CURLOPT_RESOLVE,
        CURLOPT_WRITEFUNCTION,
        CURLOPT_HEADERFUNCTION,
        CURLOPT_PROTOCOLS,
        CURLOPT_REDIR_PROTOCOLS,
        CURLOPT_RETURNTRANSFER,
        CURLOPT_CUSTOMREQUEST,
    ];

    /** @var array<int, mixed> произвольные опции cURL */
    private readonly array $curlOptions;

    /**
     * @param string|null $interface сетевой интерфейс или локальный адрес исходящих соединений
     * @param int $idleTimeout таймаут простоя в секундах: обрыв, если данные не идут (0 — выкл.)
     * @param bool $expectContinue разрешать ли `Expect: 100-continue` для больших тел
     * @param int $maxDownloadSpeed предел скорости приёма в байтах/с (0 — без предела)
     * @param int $maxUploadSpeed предел скорости передачи в байтах/с (0 — без предела)
     * @param resource|null $debug поток для отладочного журнала cURL (`CURLOPT_VERBOSE`) или `null`
     * @param bool $certificateInfo собирать ли цепочку сертификатов сервера
     * @param float $delay задержка перед отправкой в секундах
     * @param array<int, mixed> $curlOptions произвольные опции cURL (`CURLOPT_*`)
     * @param VerboseLog|null $verbose отладочный журнал cURL с маскированием секретов или `null`
     *     (если задан, заменяет поток `$debug`)
     *
     * @throws RequestException если среди опций есть защищённая пакетом
     */
    public function __construct(
        private readonly ?string $interface = null,
        private readonly int $idleTimeout = 0,
        private readonly bool $expectContinue = true,
        private readonly int $maxDownloadSpeed = 0,
        private readonly int $maxUploadSpeed = 0,
        private readonly mixed $debug = null,
        private readonly bool $certificateInfo = false,
        private readonly float $delay = 0.0,
        array $curlOptions = [],
        private readonly ?VerboseLog $verbose = null,
    ) {
        foreach (array_keys($curlOptions) as $option) {
            if (\in_array($option, self::PROTECTED_OPTIONS, true)) {
                throw new RequestException(
                    sprintf('Опция cURL %d управляется пакетом и не может быть переопределена.', $option),
                );
            }
        }

        $this->curlOptions = $curlOptions;
    }

    /**
     * Сетевой интерфейс исходящих соединений.
     *
     * @return string|null интерфейс или `null`
     */
    public function interface(): ?string
    {
        return $this->interface;
    }

    /**
     * Таймаут простоя в секундах.
     *
     * @return int секунды (0 — выключен)
     */
    public function idleTimeout(): int
    {
        return $this->idleTimeout;
    }

    /**
     * Разрешён ли `Expect: 100-continue`.
     *
     * @return bool `true`, если поведение cURL по умолчанию сохранено
     */
    public function expectsContinue(): bool
    {
        return $this->expectContinue;
    }

    /**
     * Предел скорости приёма.
     *
     * @return int байт в секунду (0 — без предела)
     */
    public function maxDownloadSpeed(): int
    {
        return $this->maxDownloadSpeed;
    }

    /**
     * Предел скорости передачи.
     *
     * @return int байт в секунду (0 — без предела)
     */
    public function maxUploadSpeed(): int
    {
        return $this->maxUploadSpeed;
    }

    /**
     * Поток отладочного журнала cURL.
     *
     * @return resource|null поток или `null`
     */
    public function debug(): mixed
    {
        return $this->debug;
    }

    /**
     * Отладочный журнал cURL с маскированием секретов.
     *
     * @return VerboseLog|null журнал или `null`
     */
    public function verbose(): ?VerboseLog
    {
        return $this->verbose;
    }

    /**
     * Собирать ли цепочку сертификатов сервера.
     *
     * @return bool `true`, если сбор включён
     */
    public function capturesCertificates(): bool
    {
        return $this->certificateInfo;
    }

    /**
     * Задержка перед отправкой.
     *
     * @return float секунды
     */
    public function delay(): float
    {
        return $this->delay;
    }

    /**
     * Произвольные опции cURL.
     *
     * @return array<int, mixed> опции
     */
    public function curlOptions(): array
    {
        return $this->curlOptions;
    }

    /**
     * Опции cURL, соответствующие настройке.
     *
     * @return array<int, mixed> опции `CURLOPT_*`
     */
    public function toCurlOptions(): array
    {
        $options = $this->curlOptions;

        if ($this->interface !== null) {
            $options[CURLOPT_INTERFACE] = $this->interface;
        }

        if ($this->idleTimeout > 0) {
            $options[CURLOPT_LOW_SPEED_LIMIT] = 1;
            $options[CURLOPT_LOW_SPEED_TIME] = $this->idleTimeout;
        }

        if ($this->maxDownloadSpeed > 0) {
            $options[CURLOPT_MAX_RECV_SPEED_LARGE] = $this->maxDownloadSpeed;
        }

        if ($this->maxUploadSpeed > 0) {
            $options[CURLOPT_MAX_SEND_SPEED_LARGE] = $this->maxUploadSpeed;
        }

        if ($this->debug !== null) {
            $options[CURLOPT_VERBOSE] = true;
            $options[CURLOPT_STDERR] = $this->debug;
        }

        if ($this->verbose instanceof VerboseLog) {
            $options[CURLOPT_VERBOSE] = true;
            $options[CURLOPT_STDERR] = $this->verbose->stream();
        }

        if ($this->certificateInfo) {
            $options[CURLOPT_CERTINFO] = true;
        }

        return $options;
    }
}
