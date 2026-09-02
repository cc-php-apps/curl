<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Performance;

use CloudCastle\Curl\Handler\HeaderParser;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * Проверки производительности горячих путей: разбор URI и заголовков не должен
 * деградировать. Пороги намеренно щедрые — цель поймать грубую регрессию, а не
 * микрозамер (точные бенчмарки — в benchmarks/, без Xdebug).
 */
#[CoversNothing]
final class PerformanceTest extends TestCase
{
    public function testUriParsingThroughput(): void
    {
        $start = hrtime(true);

        for ($i = 0; $i < 10_000; ++$i) {
            Uri::parse('https://user:pass@example.com:8443/a/b/c?x=1&y=2#frag');
        }

        $elapsed = (hrtime(true) - $start) / 1_000_000_000;

        self::assertLessThan(5.0, $elapsed);
    }

    public function testHeaderParsingThroughput(): void
    {
        $lines = [
            "HTTP/1.1 200 OK\r\n",
            "Content-Type: application/json\r\n",
            "Cache-Control: no-cache\r\n",
            "X-Request-Id: abc123\r\n",
            "\r\n",
        ];
        $start = hrtime(true);

        for ($i = 0; $i < 10_000; ++$i) {
            HeaderParser::parse($lines);
        }

        $elapsed = (hrtime(true) - $start) / 1_000_000_000;

        self::assertLessThan(5.0, $elapsed);
    }
}
