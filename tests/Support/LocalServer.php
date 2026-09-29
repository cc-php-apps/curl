<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Support;

/**
 * Локальный сервер `php -S` с тестовым маршрутизатором для проверки реального транспорта.
 */
final class LocalServer
{
    private bool $stopped = false;

    /**
     * @param resource $process процесс сервера
     */
    private function __construct(private readonly mixed $process, private readonly string $base)
    {
    }

    /**
     * Запустить сервер на свободном порту и дождаться готовности.
     *
     * @throws \RuntimeException если сервер не поднялся
     */
    public static function start(): self
    {
        $port = 9000 + random_int(0, 900);
        $router = __DIR__ . '/../Fixtures/server.php';
        $pipes = [];
        $descriptors = [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']];
        $process = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, $router], $descriptors, $pipes);

        if (!\is_resource($process)) {
            throw new \RuntimeException('Не удалось запустить php -S.');
        }

        foreach ($pipes as $pipe) {
            fclose($pipe);
        }

        $server = new self($process, 'http://127.0.0.1:' . $port);

        for ($i = 0; $i < 50; ++$i) {
            $connection = @fsockopen('127.0.0.1', $port, timeout: 0.1);

            if (\is_resource($connection)) {
                fclose($connection);

                return $server;
            }

            usleep(100_000);
        }

        $server->stop();

        throw new \RuntimeException('Сервер php -S не поднялся вовремя.');
    }

    /**
     * Адрес сервера без завершающего слеша.
     */
    public function base(): string
    {
        return $this->base;
    }

    /**
     * Остановить сервер.
     */
    public function stop(): void
    {
        if ($this->stopped) {
            return;
        }

        $this->stopped = true;
        proc_terminate($this->process);
        proc_close($this->process);
    }
}
