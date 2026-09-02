<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\PoolResult;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Timing;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PoolResult::class)]
final class PoolResultTest extends TestCase
{
    private function response(): Response
    {
        return new Response(200, 'OK', new Headers(), 'body', new Timing(), '');
    }

    public function testFulfilled(): void
    {
        $result = PoolResult::fulfilled($this->response());

        self::assertTrue($result->isFulfilled());
        self::assertSame(200, $result->response()?->status());
        self::assertNull($result->error());
    }

    public function testRejected(): void
    {
        $error = new NetworkException('boom');
        $result = PoolResult::rejected($error);

        self::assertFalse($result->isFulfilled());
        self::assertNull($result->response());
        self::assertSame($error, $result->error());
    }

    public function testResponseOrThrowReturnsResponse(): void
    {
        self::assertSame(200, PoolResult::fulfilled($this->response())->responseOrThrow()->status());
    }

    public function testResponseOrThrowThrowsStoredError(): void
    {
        $this->expectException(NetworkException::class);
        PoolResult::rejected(new NetworkException('boom'))->responseOrThrow();
    }
}
