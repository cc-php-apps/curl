<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Load;

use CloudCastle\Curl\Client;
use CloudCastle\Curl\RequestOptions;
use CloudCastle\Curl\Stream\StreamHandler;
use CloudCastle\Curl\Tests\Support\LocalServer;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * Память и утечки на реальной сети (локальный `php -S`): рост памяти после
 * прогрева на сотнях запросов, потоковая загрузка большого файла без
 * буферизации тела, пул и транспорт без cURL.
 */
#[CoversNothing]
final class MemoryTest extends TestCase
{
    private const LEAK_TOLERANCE = 131_072;

    private static ?LocalServer $server = null;

    #[\Override]
    public static function setUpBeforeClass(): void
    {
        self::$server = LocalServer::start();
    }

    #[\Override]
    public static function tearDownAfterClass(): void
    {
        self::$server?->stop();
        self::$server = null;
    }

    private function url(string $path): string
    {
        $server = self::$server;

        if (!$server instanceof LocalServer) {
            throw new \LogicException('Сервер не запущен.');
        }

        return $server->base() . $path;
    }

    private function client(): Client
    {
        return Client::create((new RequestOptions())->with(allowPrivateNetwork: true));
    }

    /**
     * @param \Closure(): void $operation
     */
    private function growth(\Closure $operation, int $warmup, int $iterations): int
    {
        for ($i = 0; $i < $warmup; ++$i) {
            $operation();
        }

        gc_collect_cycles();
        $before = memory_get_usage();

        for ($i = 0; $i < $iterations; ++$i) {
            $operation();
        }

        gc_collect_cycles();

        return memory_get_usage() - $before;
    }

    public function testSequentialRequestsDoNotLeak(): void
    {
        $client = $this->client();
        $url = $this->url('/get');

        $growth = $this->growth(static function () use ($client, $url): void {
            $client->request($url)->get();
        }, 50, 500);

        self::assertLessThan(self::LEAK_TOLERANCE, $growth);
    }

    public function testPoolDoesNotLeak(): void
    {
        $client = $this->client();
        $url = $this->url('/get');

        $growth = $this->growth(static function () use ($client, $url): void {
            $pool = $client->pool(10);

            for ($i = 0; $i < 20; ++$i) {
                $pool->addRequest($client->request($url)->build());
            }

            $pool->send();
        }, 3, 25);

        self::assertLessThan(self::LEAK_TOLERANCE, $growth);
    }

    public function testStreamTransportDoesNotLeak(): void
    {
        $client = new Client(new StreamHandler(), options: (new RequestOptions())->with(allowPrivateNetwork: true));
        $url = $this->url('/get');

        $growth = $this->growth(static function () use ($client, $url): void {
            $client->request($url)->get();
        }, 20, 200);

        self::assertLessThan(self::LEAK_TOLERANCE, $growth);
    }

    public function testStreamingDownloadKeepsMemoryFlat(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'mem');
        self::assertIsString($file);
        $peak = 0;
        $before = memory_get_usage();

        $response = $this->client()->request($this->url('/big?mb=16'))
            ->withSink($file)
            ->withProgress(static function () use (&$peak): void {
                $peak = max($peak, memory_get_usage());
            })
            ->get();

        self::assertSame(16 * 1024 * 1024, filesize($file));
        self::assertSame('', $response->body());
        self::assertGreaterThan($before, $peak);
        self::assertLessThan(2 * 1024 * 1024, $peak - $before);
        unlink($file);
    }
}
