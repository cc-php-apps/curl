<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\SsrfException;
use CloudCastle\Curl\Handler\ExchangeOutcome;
use CloudCastle\Curl\Pool;
use CloudCastle\Curl\PoolResult;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Tests\Support\CurlSimulator;
use CloudCastle\Curl\Tests\Support\SimulatedTestCase;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Pool::class)]
#[CoversClass(ExchangeOutcome::class)]
final class PoolTickTest extends SimulatedTestCase
{
    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        CurlSimulator::setDns(['93.184.216.34']);
    }

    private function request(string $path): Request
    {
        return new Request('GET', Uri::parse('https://example.com/' . $path));
    }

    /**
     * @param array<array-key, PoolResult> $results
     *
     * @return array<array-key, string>
     */
    private function bodies(array $results): array
    {
        return array_map(static fn (PoolResult $result): string => $result->responseOrThrow()->body(), $results);
    }

    public function testTickOnEmptyPoolReturnsNothing(): void
    {
        $pool = new Pool();

        self::assertTrue($pool->isIdle());
        self::assertSame([], $pool->tick());
        self::assertTrue($pool->isIdle());
    }

    public function testTickRunsQueueStepByStepWithinWindow(): void
    {
        $pool = (new Pool(2))
            ->add('a', $this->request('a'))
            ->add('b', $this->request('b'))
            ->add('c', $this->request('c'));
        CurlSimulator::queueResponse(200, [], 'A');
        CurlSimulator::queueResponse(200, [], 'B');
        CurlSimulator::queueResponse(200, [], 'C');

        self::assertFalse($pool->isIdle());
        self::assertSame(['a' => 'A', 'b' => 'B'], $this->bodies($pool->tick()));
        self::assertFalse($pool->isIdle());
        self::assertSame(['c' => 'C'], $this->bodies($pool->tick()));
        self::assertTrue($pool->isIdle());
        self::assertSame([], $pool->tick());
        self::assertSame(2, CurlSimulator::peakActiveHandles());
        self::assertSame(3, CurlSimulator::multiRemoved());
        self::assertSame([0.0, 0.0], CurlSimulator::selectTimeouts());
        self::assertSame(1, CurlSimulator::multiClosed());
    }

    public function testRequestsAddedDuringRunStartNextRun(): void
    {
        $pool = (new Pool(1))->add('a', $this->request('a'))->add('b', $this->request('b'));
        CurlSimulator::queueResponse(200, [], 'A');
        CurlSimulator::queueResponse(200, [], 'B');
        CurlSimulator::queueResponse(200, [], 'C');

        self::assertSame(['a' => 'A'], $this->bodies($pool->tick()));
        $pool->add('c', $this->request('c'));
        self::assertSame(['b' => 'B'], $this->bodies($pool->tick()));
        self::assertFalse($pool->isIdle());
        self::assertSame(['c' => 'C'], $this->bodies($pool->tick()));
        self::assertTrue($pool->isIdle());
    }

    public function testBlockingSendIsRefusedDuringNonBlockingRun(): void
    {
        $pool = (new Pool(1))->add('a', $this->request('a'))->add('b', $this->request('b'));
        $pool->tick();

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('isIdle()');

        $pool->send();
    }

    public function testRejectedRequestsFinishRunWithoutNetwork(): void
    {
        CurlSimulator::setDns(['10.0.0.1']);
        $pool = (new Pool())->add('internal', new Request('GET', Uri::parse('https://intranet.example/')));

        $results = $pool->tick();

        self::assertInstanceOf(SsrfException::class, $results['internal']->error());
        self::assertTrue($pool->isIdle());
        self::assertSame(0, CurlSimulator::multiRemoved());
    }

    public function testNonBlockingRunAcceptsServerPush(): void
    {
        $pool = (new Pool())->acceptServerPush()->add('page', $this->request('page'));
        CurlSimulator::queueResponse(200, [], 'page');
        CurlSimulator::queueResponse(200, [], 'css');
        CurlSimulator::queuePush([':scheme:https', ':authority:example.com', ':path:/app.css']);

        $results = $pool->tick();

        self::assertSame(['page' => 'page', 'push:https://example.com/app.css' => 'css'], $this->bodies($results));
        self::assertTrue($pool->isIdle());
    }
}
