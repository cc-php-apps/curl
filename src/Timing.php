<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

/**
 * Тайминги выполнения запроса, извлечённые из `curl_getinfo`.
 *
 * Все значения — в секундах и отсчитываются от старта запроса. Позволяют
 * измерять узкие места: разрешение имени, установление TCP-соединения,
 * рукопожатие TLS, время до первого байта и полное время обмена.
 *
 * @api
 */
final class Timing
{
    /**
     * @param float $namelookup время разрешения имени (DNS)
     * @param float $connect время установления TCP-соединения
     * @param float $appConnect время завершения рукопожатия TLS
     * @param float $preTransfer время до начала передачи запроса
     * @param float $startTransfer время до первого байта ответа (TTFB)
     * @param float $total полное время обмена
     * @param float $redirect суммарное время всех перенаправлений
     */
    public function __construct(
        private readonly float $namelookup = 0.0,
        private readonly float $connect = 0.0,
        private readonly float $appConnect = 0.0,
        private readonly float $preTransfer = 0.0,
        private readonly float $startTransfer = 0.0,
        private readonly float $total = 0.0,
        private readonly float $redirect = 0.0,
    ) {
    }

    /**
     * Собрать тайминги из результата `curl_getinfo`.
     *
     * @param array<array-key, mixed> $info результат `curl_getinfo`
     *
     * @return self тайминги запроса
     */
    public static function fromCurlInfo(array $info): self
    {
        return new self(
            self::readFloat($info, 'namelookup_time'),
            self::readFloat($info, 'connect_time'),
            self::readFloat($info, 'appconnect_time'),
            self::readFloat($info, 'pretransfer_time'),
            self::readFloat($info, 'starttransfer_time'),
            self::readFloat($info, 'total_time'),
            self::readFloat($info, 'redirect_time'),
        );
    }

    /**
     * Время разрешения имени (DNS).
     *
     * @return float секунды
     */
    public function namelookup(): float
    {
        return $this->namelookup;
    }

    /**
     * Время установления TCP-соединения.
     *
     * @return float секунды
     */
    public function connect(): float
    {
        return $this->connect;
    }

    /**
     * Время завершения рукопожатия TLS.
     *
     * @return float секунды
     */
    public function appConnect(): float
    {
        return $this->appConnect;
    }

    /**
     * Время до начала передачи запроса.
     *
     * @return float секунды
     */
    public function preTransfer(): float
    {
        return $this->preTransfer;
    }

    /**
     * Время до первого байта ответа (TTFB).
     *
     * @return float секунды
     */
    public function startTransfer(): float
    {
        return $this->startTransfer;
    }

    /**
     * Полное время обмена.
     *
     * @return float секунды
     */
    public function total(): float
    {
        return $this->total;
    }

    /**
     * Суммарное время перенаправлений.
     *
     * @return float секунды
     */
    public function redirect(): float
    {
        return $this->redirect;
    }

    /**
     * Тайминги как ассоциативный массив (для логов и метрик).
     *
     * @return array<string, float> имя фазы → секунды
     */
    public function toArray(): array
    {
        return [
            'namelookup' => $this->namelookup,
            'connect' => $this->connect,
            'appconnect' => $this->appConnect,
            'pretransfer' => $this->preTransfer,
            'starttransfer' => $this->startTransfer,
            'total' => $this->total,
            'redirect' => $this->redirect,
        ];
    }

    /**
     * Прочитать число с плавающей точкой из результата `curl_getinfo`.
     *
     * @param array<array-key, mixed> $info результат `curl_getinfo`
     * @param string $key имя поля
     *
     * @return float значение или `0.0`
     */
    private static function readFloat(array $info, string $key): float
    {
        return isset($info[$key]) && is_numeric($info[$key]) ? (float) $info[$key] : 0.0;
    }
}
