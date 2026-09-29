<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\CurlException;
use CloudCastle\Curl\Promise;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Promise::class)]
final class PromiseTest extends TestCase
{
    public function testIsLazyAndSettlesOnce(): void
    {
        $calls = new \ArrayObject();
        $promise = new Promise(static function () use ($calls): int {
            $calls->append(true);

            return 7;
        });

        self::assertSame(Promise::PENDING, $promise->state());
        self::assertCount(0, $calls);
        self::assertSame(7, $promise->wait());
        self::assertSame(7, $promise->wait());
        self::assertCount(1, $calls);
        self::assertSame(Promise::FULFILLED, $this->stateOf($promise));
    }

    private function stateOf(Promise $promise): string
    {
        return $promise->state();
    }

    public function testRejectedPromiseRethrowsSameReason(): void
    {
        $reason = new \RuntimeException('boom');
        $promise = Promise::reject($reason);

        foreach ([1, 2] as $attempt) {
            try {
                $promise->wait();
                self::fail('Ожидалось исключение на попытке ' . $attempt);
            } catch (\RuntimeException $e) {
                self::assertSame($reason, $e);
            }
        }

        self::assertSame(Promise::REJECTED, $promise->state());
    }

    public function testResolveAndNullResolver(): void
    {
        self::assertSame('v', Promise::resolve('v')->wait());

        $empty = new Promise(null);
        self::assertNull($empty->wait());
        self::assertSame(Promise::PENDING, $empty->state());
    }

    public function testThenTransformsValueAndIsLazy(): void
    {
        $calls = new \ArrayObject();
        $source = Promise::resolve(2);
        $chained = $source->then(static function (mixed $value) use ($calls): int {
            $calls->append(true);

            return \is_int($value) ? $value * 10 : 0;
        });

        self::assertCount(0, $calls);
        self::assertSame(Promise::PENDING, $source->state());
        self::assertSame(20, $chained->wait());
        self::assertCount(1, $calls);
    }

    public function testThenWithoutHandlersPassesValueAndError(): void
    {
        self::assertSame(5, Promise::resolve(5)->then()->wait());

        $reason = new \LogicException('x');
        $this->expectExceptionObject($reason);
        Promise::reject($reason)->then(static fn (): int => 1)->wait();
    }

    public function testOtherwiseRecoversFromError(): void
    {
        $recovered = Promise::reject(new \RuntimeException('fail'))
            ->otherwise(static fn (\Throwable $e): string => 'recovered: ' . $e->getMessage());

        self::assertSame('recovered: fail', $recovered->wait());
        self::assertSame(3, Promise::resolve(3)->otherwise(static fn (): int => 0)->wait());
    }

    public function testNestedPromiseIsUnwrapped(): void
    {
        $promise = Promise::resolve(1)->then(static fn (): Promise => Promise::resolve('inner'));

        self::assertSame('inner', $promise->wait());
    }

    public function testRejectedNestedPromiseRejectsOuter(): void
    {
        $reason = new \RuntimeException('nested');
        $promise = new Promise(static fn (): Promise => Promise::reject($reason));

        try {
            $promise->wait();
            self::fail('Ожидалось исключение');
        } catch (\RuntimeException $e) {
            self::assertSame($reason, $e);
        }

        self::assertSame(Promise::REJECTED, $promise->state());
    }

    public function testAllKeepsKeys(): void
    {
        $values = Promise::all(['a' => Promise::resolve(1), 'b' => Promise::resolve(2)])->wait();

        self::assertSame(['a' => 1, 'b' => 2], $values);
    }

    public function testAllRejectsOnFirstError(): void
    {
        $reason = new \RuntimeException('first');

        $this->expectExceptionObject($reason);
        Promise::all([Promise::resolve(1), Promise::reject($reason)])->wait();
    }

    public function testSettleReportsEveryOutcome(): void
    {
        $reason = new \RuntimeException('bad');
        $outcomes = Promise::settle(['ok' => Promise::resolve('v'), 'ko' => Promise::reject($reason)])->wait();

        self::assertSame([
            'ok' => ['state' => Promise::FULFILLED, 'value' => 'v'],
            'ko' => ['state' => Promise::REJECTED, 'reason' => $reason],
        ], $outcomes);
    }

    public function testAnyReturnsFirstSuccess(): void
    {
        $promise = Promise::any(
            [Promise::reject(new \RuntimeException('a')), Promise::resolve('b'), Promise::resolve('c')],
        );

        self::assertSame('b', $promise->wait());
    }

    public function testAnyRejectsWithLastErrorWhenAllFail(): void
    {
        $last = new \RuntimeException('last');

        $this->expectExceptionObject($last);
        Promise::any([Promise::reject(new \RuntimeException('first')), Promise::reject($last)])->wait();
    }

    public function testAnyOfNothingRejects(): void
    {
        $this->expectException(CurlException::class);
        $this->expectExceptionMessage('Нет промисов');
        Promise::any([])->wait();
    }
}
