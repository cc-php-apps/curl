<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

/**
 * Статический фасад для быстрого доступа к общему клиенту.
 *
 * Удобен для разовых запросов без ручного создания {@see Client}. Под капотом
 * используется единый клиент со стандартным конвейером; его можно заменить
 * своим (например, с {@see \CloudCastle\Curl\Handler\MockHandler}) через
 * {@see Curl::use()} — это же нужно для изоляции в тестах.
 *
 * @api
 */
final class Curl
{
    /** Общий клиент фасада или `null` до первого обращения. */
    private static ?Client $client = null;

    /**
     * Задать общий клиент фасада.
     *
     * @param Client $client клиент
     */
    public static function use(Client $client): void
    {
        self::$client = $client;
    }

    /**
     * Общий клиент фасада (создаётся при первом обращении).
     *
     * @return Client общий клиент
     */
    public static function client(): Client
    {
        return self::$client ??= Client::create();
    }

    /**
     * Сбросить общий клиент к стандартному (полезно между тестами).
     */
    public static function reset(): void
    {
        self::$client = null;
    }

    /**
     * Начать построение запроса к адресу.
     *
     * @param string $url адрес запроса
     *
     * @return PendingRequest конструктор запроса
     */
    public static function request(string $url): PendingRequest
    {
        return self::client()->request($url);
    }

    /**
     * Создать пул для параллельного выполнения запросов.
     *
     * @param int $concurrency максимум одновременных запросов
     *
     * @return Pool пул запросов
     */
    public static function pool(int $concurrency = 10): Pool
    {
        return self::client()->pool($concurrency);
    }
}
