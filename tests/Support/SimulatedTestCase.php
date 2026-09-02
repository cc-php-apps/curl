<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Support;

use PHPUnit\Framework\TestCase;

/**
 * Базовый тест-кейс с активированной симуляцией обмена cURL.
 *
 * Перед каждым тестом состояние {@see CurlSimulator} сбрасывается и включается
 * симуляция, после теста — сбрасывается снова. Так модульные тесты выполняются
 * детерминированно и без обращения к сети.
 *
 * @internal
 */
abstract class SimulatedTestCase extends TestCase
{
    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        CurlSimulator::reset();
        CurlSimulator::activate();
    }

    #[\Override]
    protected function tearDown(): void
    {
        CurlSimulator::reset();
        parent::tearDown();
    }
}
