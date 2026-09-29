<?php

declare(strict_types=1);

namespace CloudCastle\Curl\EventSource;

use CloudCastle\Curl\Client;
use CloudCastle\Curl\Exception\HttpStatusException;
use CloudCastle\Curl\Exception\NetworkException;

/**
 * Клиент Server-Sent Events с переподключением.
 *
 * Подписывается на поток `text/event-stream`, разбирает его по мере поступления
 * ({@see EventStreamParser}) и передаёт события обработчику. При сетевом сбое
 * переподключается не более `$maxReconnects` раз, выдерживая рекомендованную
 * сервером паузу (`retry`) и сообщая `Last-Event-ID`, чтобы сервер продолжил
 * поток без потерь. Обработчик может вернуть `false`, чтобы отписаться.
 * Общий таймаут для потока снимается (поток бесконечен); от зависаний
 * защищает таймаут простоя ({@see \CloudCastle\Curl\Tuning}).
 *
 * @api
 */
final class EventSource
{
    /** Пауза переподключения по умолчанию, мс (HTML Living Standard). */
    private const DEFAULT_RETRY = 3000;

    /** @var callable(int): void */
    private readonly mixed $sleeper;

    /**
     * @param Client $client клиент, выполняющий подписку
     * @param int $maxReconnects максимум переподключений после сбоев
     * @param (callable(int): void)|null $sleeper пауза в микросекундах (для тестов)
     */
    public function __construct(
        private readonly Client $client,
        private readonly int $maxReconnects = 3,
        ?callable $sleeper = null,
    ) {
        $this->sleeper = $sleeper ?? usleep(...);
    }

    /**
     * Подписаться на поток и обрабатывать события до его закрытия.
     *
     * @param string $url адрес потока
     * @param callable(ServerSentEvent): mixed $onEvent обработчик события (`false` — отписаться)
     *
     * @throws NetworkException если исчерпаны переподключения
     * @throws HttpStatusException если сервер ответил кодом ошибки
     */
    public function listen(string $url, callable $onEvent): void
    {
        $parser = new EventStreamParser();
        $reconnects = 0;

        while (true) {
            $request = $this->client->request($url)
                ->withHeaders(['Accept' => 'text/event-stream', 'Cache-Control' => 'no-cache'])
                ->withTimeout(0.0, $this->client->options()->connectTimeout())
                ->withSink(static function (string $chunk) use ($parser, $onEvent): bool {
                    foreach ($parser->push($chunk) as $event) {
                        if ($onEvent($event) === false) {
                            return false;
                        }
                    }

                    return true;
                });

            if ($parser->lastEventId() !== '') {
                $request->withHeader('Last-Event-ID', $parser->lastEventId());
            }

            try {
                $request->get()->throwIfError();

                return;
            } catch (NetworkException $e) {
                if (++$reconnects > $this->maxReconnects) {
                    throw $e;
                }

                ($this->sleeper)(($parser->retry() ?? self::DEFAULT_RETRY) * 1000);
            }
        }
    }
}
