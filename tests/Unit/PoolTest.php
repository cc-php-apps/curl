<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Body;
use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\Exception\ResponseSizeException;
use CloudCastle\Curl\Exception\SsrfException;
use CloudCastle\Curl\Handler\ExchangeOutcome;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Pool;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\RequestOptions;
use CloudCastle\Curl\Security\Redactor;
use CloudCastle\Curl\Tests\Support\CurlSimulator;
use CloudCastle\Curl\Tests\Support\SimulatedTestCase;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Pool::class)]
#[CoversClass(ExchangeOutcome::class)]
final class PoolTest extends SimulatedTestCase
{
    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        CurlSimulator::setDns(['93.184.216.34']);
    }

    /**
     * @param string|(callable(string): void)|null $sink
     */
    private function request(
        string $path = '/',
        ?RequestOptions $options = null,
        string|callable|null $sink = null,
    ): Request {
        return new Request(
            'GET',
            Uri::parse('https://example.com' . $path),
            new Headers(),
            null,
            null,
            $options ?? new RequestOptions(),
            $sink,
        );
    }

    public function testEmptyPoolReturnsNothing(): void
    {
        self::assertSame([], (new Pool())->send());
    }

    public function testConcurrencyDefaultAndCustom(): void
    {
        self::assertSame(10, (new Pool())->concurrency());
        self::assertSame(4, (new Pool(4))->concurrency());
    }

    public function testSecondSendOnSamePoolResetsState(): void
    {
        $pool = new Pool();
        CurlSimulator::queueResponse(200);
        $pool->add('first', $this->request('/a'));
        $first = $pool->send();

        self::assertCount(1, $first);
        self::assertArrayHasKey('first', $first);

        CurlSimulator::queueResponse(200);
        $pool->add('second', $this->request('/b'));
        $second = $pool->send();

        self::assertCount(1, $second);
        self::assertArrayHasKey('second', $second);
        self::assertArrayNotHasKey('first', $second);
    }

    public function testEffectiveUrlReturnedWhenInfoHasUrl(): void
    {
        CurlSimulator::queueResponse(200, [], 'body', ['url' => 'https://final.example/z']);

        $results = (new Pool())->add('x', $this->request('/a'))->send();

        self::assertSame('https://final.example/z', $results['x']->responseOrThrow()->effectiveUrl());
    }

    public function testConcurrencyWindowLimitsSimultaneousHandles(): void
    {
        for ($i = 0; $i < 6; ++$i) {
            CurlSimulator::queueResponse(200);
        }

        $pool = new Pool(2);

        for ($i = 0; $i < 6; ++$i) {
            $pool->addRequest($this->request('/r' . $i));
        }

        $pool->send();

        self::assertSame(2, CurlSimulator::peakActiveHandles());
    }

    public function testResumeAppendsInPool(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'dl');
        file_put_contents($path, 'HEAD-');
        CurlSimulator::queueResponse(206, [], 'tail');
        $request = new Request(
            'GET',
            Uri::parse('https://example.com/a'),
            new Headers(),
            null,
            null,
            new RequestOptions(),
            $path,
            null,
            5,
        );

        try {
            (new Pool())->add('x', $request)->send();

            self::assertSame('HEAD-tail', (string) file_get_contents($path));
        } finally {
            @unlink($path);
        }
    }

    public function testCallableSinkLeavesSinkPathNull(): void
    {
        $captured = '';
        $sink = static function (string $chunk) use (&$captured): void {
            $captured .= $chunk;
        };
        CurlSimulator::queueResponse(200, [], 'streamed');

        $results = (new Pool())->add('x', $this->request('/a', null, $sink))->send();

        self::assertNull($results['x']->responseOrThrow()->sinkPath());
        self::assertSame('streamed', $captured);
    }

    public function testEffectiveUrlEmptyWhenInfoLacksUrl(): void
    {
        CurlSimulator::queueRaw(["HTTP/1.1 200 OK\r\n", "\r\n"], 'body', ['http_code' => 200]);

        $results = (new Pool())->add('x', $this->request('/a'))->send();

        self::assertSame('', $results['x']->responseOrThrow()->effectiveUrl());
    }

    public function testStatusFromStringHttpCode(): void
    {
        CurlSimulator::queueRaw([], '', ['http_code' => '222', 'url' => 'https://example.com/a']);

        $results = (new Pool())->add('x', $this->request('/a'))->send();

        self::assertSame(222, $results['x']->responseOrThrow()->status());
    }

    public function testStatusZeroWhenNoHttpCode(): void
    {
        CurlSimulator::queueRaw([], '', ['url' => 'https://example.com/a']);

        $results = (new Pool())->add('x', $this->request('/a'))->send();

        self::assertSame(0, $results['x']->responseOrThrow()->status());
    }

    public function testDeletedUploadFileYieldsNoUploadStream(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, 'body');
        $body = Body::fromFile($path);
        unlink($path);
        CurlSimulator::queueResponse(200, [], 'ok');
        $request = new Request('PUT', Uri::parse('https://example.com/a'), new Headers(), $body);

        $results = (new Pool())->add('x', $request)->send();

        self::assertTrue($results['x']->isFulfilled());
    }

    public function testRemovesEachHandleFromMulti(): void
    {
        CurlSimulator::queueResponse(200);
        CurlSimulator::queueResponse(200);
        (new Pool())->addRequest($this->request('/a'))->addRequest($this->request('/b'))->send();

        self::assertSame(2, CurlSimulator::multiRemoved());
    }

    public function testClosesResources(): void
    {
        $upload = (string) tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($upload, 'body');
        $sink = (string) tempnam(sys_get_temp_dir(), 'dl');
        CurlSimulator::queueResponse(200, [], 'ok');
        $request = new Request(
            'PUT',
            Uri::parse('https://example.com/a'),
            new Headers(),
            Body::fromFile($upload),
            null,
            new RequestOptions(),
            $sink,
        );

        try {
            (new Pool())->add('x', $request)->send();

            self::assertSame(2, CurlSimulator::openResources());
            self::assertTrue(CurlSimulator::resourcesBalanced());
        } finally {
            @unlink($upload);
            @unlink($sink);
        }
    }

    public function testConcurrentRequestsKeyed(): void
    {
        CurlSimulator::queueResponse(200, [], 'first');
        CurlSimulator::queueResponse(201, [], 'second');

        $results = (new Pool())
            ->add('a', $this->request('/a'))
            ->add('b', $this->request('/b'))
            ->send();

        self::assertCount(2, $results);
        $a = $results['a']->responseOrThrow();
        $b = $results['b']->responseOrThrow();
        self::assertSame(200, $a->status());
        self::assertSame('first', $a->body());
        self::assertSame(201, $b->status());
        self::assertSame('second', $b->body());
    }

    public function testAutoKeyedRequests(): void
    {
        CurlSimulator::queueResponse(200);
        CurlSimulator::queueResponse(200);

        $results = (new Pool())->addRequest($this->request('/a'))->addRequest($this->request('/b'))->send();

        self::assertArrayHasKey(0, $results);
        self::assertArrayHasKey(1, $results);
    }

    public function testConcurrencyWindowProcessesAll(): void
    {
        CurlSimulator::queueResponse(200);
        CurlSimulator::queueResponse(200);
        CurlSimulator::queueResponse(200);

        $pool = new Pool(1);
        $pool->addRequest($this->request('/a'))->addRequest($this->request('/b'))->addRequest($this->request('/c'));
        $results = $pool->send();

        self::assertCount(3, $results);

        foreach ($results as $result) {
            self::assertTrue($result->isFulfilled());
        }
    }

    public function testSsrfRejection(): void
    {
        CurlSimulator::setDns(['127.0.0.1']);
        $results = (new Pool())->add('x', $this->request('/a'))->send();

        self::assertFalse($results['x']->isFulfilled());
        self::assertInstanceOf(SsrfException::class, $results['x']->error());
    }

    public function testNetworkErrorRejection(): void
    {
        CurlSimulator::queueError(7, 'refused');
        $results = (new Pool())->add('x', $this->request('/a'))->send();

        self::assertInstanceOf(NetworkException::class, $results['x']->error());
    }

    public function testResponseTooLargeRejection(): void
    {
        CurlSimulator::queueResponse(200, [], str_repeat('x', 100));
        $options = (new RequestOptions())->with(maxResponseSize: 10);
        $results = (new Pool())->add('x', $this->request('/a', $options))->send();

        self::assertInstanceOf(ResponseSizeException::class, $results['x']->error());
    }

    public function testInitFailureRejection(): void
    {
        CurlSimulator::failInit();
        $results = (new Pool())->add('x', $this->request('/a'))->send();

        self::assertInstanceOf(NetworkException::class, $results['x']->error());
    }

    public function testStatusFallsBackToInfoHttpCode(): void
    {
        CurlSimulator::queueRaw([], '', ['http_code' => 222, 'url' => 'https://example.com/a']);
        $results = (new Pool())->add('x', $this->request('/a'))->send();

        self::assertSame(222, $results['x']->response()?->status());
    }

    public function testStreamsToFileSinkTruncatingExisting(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'pool');
        file_put_contents($path, 'STALE-CONTENT');
        CurlSimulator::queueResponse(200, [], 'downloaded');

        try {
            $results = (new Pool())->add('x', $this->request('/a', null, $path))->send();

            self::assertSame($path, $results['x']->responseOrThrow()->sinkPath());
            self::assertSame('downloaded', (string) file_get_contents($path));
        } finally {
            @unlink($path);
        }
    }

    public function testIgnoresSpuriousMessages(): void
    {
        CurlSimulator::queueResponse(200, [], 'real');
        $untracked = curl_init();
        self::assertInstanceOf(\CurlHandle::class, $untracked);
        CurlSimulator::seedMessage(123);
        CurlSimulator::seedMessage($untracked);

        try {
            $results = (new Pool())->add('x', $this->request('/a'))->send();

            self::assertSame('real', $results['x']->response()?->body());
            self::assertCount(1, $results);
        } finally {
            unset($untracked);
        }
    }

    public function testUploadInPool(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, 'body');
        CurlSimulator::queueResponse(200);

        try {
            $request = new Request('PUT', Uri::parse('https://example.com/a'), new Headers(), Body::fromFile($path));
            $results = (new Pool())->add('x', $request)->send();

            self::assertTrue($results['x']->isFulfilled());
        } finally {
            @unlink($path);
        }
    }

    public function testCustomRedactorMasksSecretsInRejections(): void
    {
        CurlSimulator::setDns(['93.184.216.34']);
        CurlSimulator::queueError(7, 'refused by token-42');
        $pool = (new Pool(redactor: (new Redactor())->withSecret('token-42')))
            ->add('a', new Request('GET', Uri::parse('https://example.com/')));

        $error = $pool->send()['a']->error();

        self::assertInstanceOf(NetworkException::class, $error);
        self::assertStringNotContainsString('token-42', $error->getMessage());
    }

    public function testVerboseLogFlushedAfterEachCompletedRequest(): void
    {
        $received = [];
        $log = new \CloudCastle\Curl\VerboseLog(static function (string $text) use (&$received): void {
            $received[] = $text;
        });
        $options = new RequestOptions(tuning: new \CloudCastle\Curl\Tuning(verbose: $log));
        $pool = new Pool();

        fwrite($log->stream(), "> Cookie: a=b\n");
        CurlSimulator::queueResponse(200);
        $pool->add('only', $this->request('/a', $options));
        $pool->send();

        self::assertSame(["> Cookie: ***\n"], $received);
    }
}
