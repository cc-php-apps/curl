<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Support;

use Psr\Log\AbstractLogger;

/**
 * Логгер PSR-3, запоминающий записи для проверок.
 */
final class RecordingLogger extends AbstractLogger
{
    /**
     * @var list<array{mixed, string, array<array-key, mixed>}> уровень, сообщение и контекст
     */
    public array $records = [];

    /**
     * @param mixed $level
     * @param array<array-key, mixed> $context
     */
    #[\Override]
    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $this->records[] = [$level, (string) $message, $context];
    }
}
