<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Load;

use CloudCastle\Curl\Client;
use CloudCastle\Curl\Pool;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Tests\Support\CurlSimulator;
use CloudCastle\Curl\Tests\Support\SimulatedTestCase;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * Нагрузочные проверки: массовые последовательные и параллельные запросы,
 * контроль отсутствия неограниченного роста памяти.
 */
#[CoversNothing]
final class LoadTest extends SimulatedTestCase
{
    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        CurlSimulator::setDns(['93.184.216.34']);
    }

    public function testManySequentialRequests(): void
    {
        $client = Client::create();

        $successes = 0;

        for ($i = 0; $i < 2_000; ++$i) {
            CurlSimulator::queueResponse(200, [], 'ok');

            if ($client->request('https://example.com/')->get()->isSuccessful()) {
                ++$successes;
            }
        }

        self::assertSame(2_000, $successes);
    }

    public function testLargePoolAcrossWindows(): void
    {
        $pool = new Pool(20);

        for ($i = 0; $i < 500; ++$i) {
            CurlSimulator::queueResponse(200, [], (string) $i);
            $pool->add('r' . $i, new Request('GET', Uri::parse('https://example.com/' . $i)));
        }

        $results = $pool->send();

        self::assertCount(500, $results);

        foreach ($results as $result) {
            self::assertTrue($result->isFulfilled());
        }
    }

    public function testMemoryStaysBoundedOverManyRequests(): void
    {
        $client = Client::create();

        CurlSimulator::queueResponse(200, [], 'warmup');
        $client->request('https://example.com/')->get();
        $baseline = memory_get_usage();

        for ($i = 0; $i < 3_000; ++$i) {
            CurlSimulator::queueResponse(200, [], 'ok');
            $client->request('https://example.com/')->get();
        }

        self::assertLessThan(2_000_000, memory_get_usage() - $baseline);
    }
}
