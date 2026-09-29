<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Support;

/**
 * Накопитель целых значений (например, пауз), передаваемый в замыкания.
 */
final class Recorder
{
    /**
     * @var list<int> записанные значения
     */
    private array $values = [];

    public function record(int $value): void
    {
        $this->values[] = $value;
    }

    /**
     * @return list<int> записанные значения по порядку
     */
    public function values(): array
    {
        return $this->values;
    }
}
