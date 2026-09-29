<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\RequestException;
use CloudCastle\Curl\Tuning;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Tuning::class)]
final class TuningTest extends TestCase
{
    public function testDefaultsProduceNoOptions(): void
    {
        $tuning = new Tuning();

        self::assertNull($tuning->interface());
        self::assertSame(0, $tuning->idleTimeout());
        self::assertTrue($tuning->expectsContinue());
        self::assertSame(0, $tuning->maxDownloadSpeed());
        self::assertSame(0, $tuning->maxUploadSpeed());
        self::assertNull($tuning->debug());
        self::assertFalse($tuning->capturesCertificates());
        self::assertSame(0.0, $tuning->delay());
        self::assertSame([], $tuning->curlOptions());
        self::assertSame([], $tuning->toCurlOptions());
    }

    public function testAllSettingsMapToCurlOptions(): void
    {
        $debug = fopen('php://memory', 'w+b');
        self::assertIsResource($debug);

        $tuning = new Tuning(
            interface: 'eth0',
            idleTimeout: 15,
            expectContinue: false,
            maxDownloadSpeed: 1000,
            maxUploadSpeed: 500,
            debug: $debug,
            certificateInfo: true,
            delay: 0.25,
            curlOptions: [CURLOPT_BUFFERSIZE => 4096],
        );

        self::assertSame('eth0', $tuning->interface());
        self::assertSame(15, $tuning->idleTimeout());
        self::assertFalse($tuning->expectsContinue());
        self::assertSame(1000, $tuning->maxDownloadSpeed());
        self::assertSame(500, $tuning->maxUploadSpeed());
        self::assertSame($debug, $tuning->debug());
        self::assertTrue($tuning->capturesCertificates());
        self::assertSame(0.25, $tuning->delay());
        self::assertSame([CURLOPT_BUFFERSIZE => 4096], $tuning->curlOptions());
        self::assertSame([
            CURLOPT_BUFFERSIZE => 4096,
            CURLOPT_INTERFACE => 'eth0',
            CURLOPT_LOW_SPEED_LIMIT => 1,
            CURLOPT_LOW_SPEED_TIME => 15,
            CURLOPT_MAX_RECV_SPEED_LARGE => 1000,
            CURLOPT_MAX_SEND_SPEED_LARGE => 500,
            CURLOPT_VERBOSE => true,
            CURLOPT_STDERR => $debug,
            CURLOPT_CERTINFO => true,
        ], $tuning->toCurlOptions());

        fclose($debug);
    }

    public function testMinimalPositiveLimitsAreApplied(): void
    {
        $options = (new Tuning(idleTimeout: 1, maxDownloadSpeed: 1, maxUploadSpeed: 1))->toCurlOptions();

        self::assertSame(1, $options[CURLOPT_LOW_SPEED_TIME]);
        self::assertSame(1, $options[CURLOPT_MAX_RECV_SPEED_LARGE]);
        self::assertSame(1, $options[CURLOPT_MAX_SEND_SPEED_LARGE]);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function protectedOptions(): iterable
    {
        yield 'url' => [CURLOPT_URL];

        yield 'verify peer' => [CURLOPT_SSL_VERIFYPEER];

        yield 'verify host' => [CURLOPT_SSL_VERIFYHOST];

        yield 'follow location' => [CURLOPT_FOLLOWLOCATION];

        yield 'resolve' => [CURLOPT_RESOLVE];

        yield 'write function' => [CURLOPT_WRITEFUNCTION];

        yield 'header function' => [CURLOPT_HEADERFUNCTION];

        yield 'protocols' => [CURLOPT_PROTOCOLS];

        yield 'redirect protocols' => [CURLOPT_REDIR_PROTOCOLS];

        yield 'return transfer' => [CURLOPT_RETURNTRANSFER];

        yield 'custom request' => [CURLOPT_CUSTOMREQUEST];
    }

    #[DataProvider('protectedOptions')]
    public function testRejectsProtectedOption(int $option): void
    {
        $this->expectException(RequestException::class);
        $this->expectExceptionMessage(sprintf('Опция cURL %d управляется пакетом', $option));

        new Tuning(curlOptions: [CURLOPT_BUFFERSIZE => 1024, $option => true]);
    }
}
