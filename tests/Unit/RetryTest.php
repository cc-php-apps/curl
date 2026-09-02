<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Retry\Backoff;
use CloudCastle\Curl\Retry\RetryPolicy;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Backoff::class)]
#[CoversClass(RetryPolicy::class)]
final class RetryTest extends TestCase
{
    public function testBackoffExponentialWithoutJitter(): void
    {
        $backoff = new Backoff(baseDelay: 0.5, multiplier: 2.0, maxDelay: 100.0, jitter: false);

        self::assertSame(0.5, $backoff->delayFor(1));
        self::assertSame(1.0, $backoff->delayFor(2));
        self::assertSame(2.0, $backoff->delayFor(3));
    }

    public function testBackoffCapsAtMaxDelay(): void
    {
        $backoff = new Backoff(baseDelay: 1.0, multiplier: 10.0, maxDelay: 5.0, jitter: false);

        self::assertSame(5.0, $backoff->delayFor(5));
    }

    public function testBackoffJitterAddsProvidedFraction(): void
    {
        $backoff = new Backoff(baseDelay: 2.0, multiplier: 1.0, maxDelay: 100.0, jitter: true);

        self::assertSame(3.0, $backoff->delayFor(1, 0.5));
    }

    public function testBackoffExplicitZeroFractionAddsNoJitter(): void
    {
        $backoff = new Backoff(baseDelay: 2.0, multiplier: 1.0, maxDelay: 100.0, jitter: true);
        mt_srand(1);

        self::assertSame(2.0, $backoff->delayFor(1, 0.0));
    }

    public function testBackoffDefaultJitterUsesRandomFraction(): void
    {
        $backoff = new Backoff(baseDelay: 1.0, multiplier: 1.0, maxDelay: 100.0, jitter: true);
        mt_srand(20_240_902);
        $expectedFraction = (float) (mt_rand() / mt_getrandmax());
        mt_srand(20_240_902);
        $delay = $backoff->delayFor(1);

        self::assertSame(1.0 + $expectedFraction, $delay);
        self::assertGreaterThan(1.0, $delay);
    }

    public function testBackoffJitterOnByDefault(): void
    {
        $backoff = new Backoff(baseDelay: 1.0, multiplier: 1.0, maxDelay: 100.0);
        mt_srand(31_337);
        $expectedFraction = (float) (mt_rand() / mt_getrandmax());
        mt_srand(31_337);

        self::assertSame(1.0 + $expectedFraction, $backoff->delayFor(1));
    }

    public function testBackoffExponentAppliesToSecondAttempt(): void
    {
        $backoff = new Backoff(baseDelay: 1.0, multiplier: 3.0, maxDelay: 100.0, jitter: false);

        self::assertSame(9.0, $backoff->delayFor(3));
    }

    public function testPolicyDefaultsNoRetries(): void
    {
        $policy = new RetryPolicy();

        self::assertSame(0, $policy->maxRetries());
        self::assertTrue($policy->retriesNetworkError());
        self::assertTrue($policy->retriesTimeout());
        self::assertTrue($policy->respectsRetryAfter());
    }

    public function testPolicyRetriesStatus(): void
    {
        $policy = new RetryPolicy(3);

        foreach ([429, 500, 502, 503, 504] as $status) {
            self::assertTrue($policy->retriesStatus($status), "статус {$status}");
        }

        self::assertFalse($policy->retriesStatus(404));
        self::assertFalse($policy->retriesStatus(200));
        self::assertFalse($policy->retriesStatus(501));
    }

    public function testPolicyDelayForAppliesJitterFromBackoff(): void
    {
        $policy = new RetryPolicy(3, new Backoff(baseDelay: 1.0, multiplier: 1.0, maxDelay: 100.0, jitter: true));
        mt_srand(777);
        $expectedFraction = (float) (mt_rand() / mt_getrandmax());
        mt_srand(777);
        $delay = $policy->delayFor(1);

        self::assertSame(1.0 + $expectedFraction, $delay);
    }

    public function testPolicyCustomStatusesAndFlags(): void
    {
        $policy = new RetryPolicy(2, new Backoff(), [418], false, false, false);

        self::assertTrue($policy->retriesStatus(418));
        self::assertFalse($policy->retriesStatus(503));
        self::assertFalse($policy->retriesNetworkError());
        self::assertFalse($policy->retriesTimeout());
        self::assertFalse($policy->respectsRetryAfter());
    }

    public function testPolicyDelegatesDelay(): void
    {
        $policy = new RetryPolicy(3, new Backoff(baseDelay: 2.0, multiplier: 1.0, maxDelay: 10.0, jitter: false));

        self::assertSame(2.0, $policy->delayFor(1));
    }
}
