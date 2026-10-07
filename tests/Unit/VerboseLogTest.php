<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\RequestException;
use CloudCastle\Curl\Security\Redactor;
use CloudCastle\Curl\Tests\Support\RecordingLogger;
use CloudCastle\Curl\Tuning;
use CloudCastle\Curl\VerboseLog;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Отладочный журнал cURL: приёмники, маскирование, очистка буфера.
 */
#[CoversClass(VerboseLog::class)]
#[CoversClass(Tuning::class)]
final class VerboseLogTest extends TestCase
{
    /**
     * Журнал уходит в функцию замаскированным, буфер после передачи пуст.
     */
    public function testCallableReceivesMaskedText(): void
    {
        $received = [];
        $log = new VerboseLog(static function (string $text) use (&$received): void {
            $received[] = $text;
        }, (new Redactor(['X-Key']))->withSecret('s3cr3t'));

        fwrite($log->stream(), "> GET /?password=s3cr3t HTTP/1.1\r\n> X-Key: abc\r\n> Authorization: Basic xyz\r\n");
        $log->flush();
        fwrite($log->stream(), "< HTTP/1.1 200 OK\r\n");
        $log->flush();
        $log->flush();

        self::assertSame([
            "> GET /?password=*** HTTP/1.1\r\n> X-Key: ***\r\n> Authorization: ***\r\n",
            "< HTTP/1.1 200 OK\r\n",
        ], $received);
        self::assertSame('', file_get_contents($this->path($log)));
    }

    /**
     * Недописанная строка ждёт следующего вызова и маскируется целиком.
     */
    public function testPartialLineWaitsForCompletion(): void
    {
        $received = [];
        $log = new VerboseLog(static function (string $text) use (&$received): void {
            $received[] = $text;
        });

        fwrite($log->stream(), "* one\n> Authorization: Bea");
        $log->flush();
        fwrite($log->stream(), "rer t\n* two\n");
        $log->flush();
        fwrite($log->stream(), "* three\n");
        $log->flush();

        self::assertSame(["* one\n", "> Authorization: ***\n* two\n", "* three\n"], $received);
    }

    /**
     * Настоящий cURL пишет через буфер stdio: журнал пула доходит до приёмника.
     */
    public function testRealCurlMultiOutputIsFlushed(): void
    {
        $output = '';
        $log = new VerboseLog(static function (string $text) use (&$output): void {
            $output .= $text;
        });
        $multi = \curl_multi_init();
        $handle = \curl_init('file://' . __FILE__);
        self::assertInstanceOf(\CurlHandle::class, $handle);
        \curl_setopt_array($handle, [
            CURLOPT_VERBOSE => true,
            CURLOPT_STDERR => $log->stream(),
            CURLOPT_RETURNTRANSFER => true,
        ]);
        \curl_multi_add_handle($multi, $handle);

        do {
            \curl_multi_exec($multi, $running);
        } while ($running > 0);

        $log->flush();
        \curl_multi_remove_handle($multi, $handle);

        self::assertNotSame('', $output);
    }

    /**
     * Временный файл удаляется вместе с журналом.
     */
    public function testTemporaryFileRemoved(): void
    {
        $log = new VerboseLog(new RecordingLogger());
        $path = $this->path($log);

        self::assertFileExists($path);
        unset($log);
        self::assertFileDoesNotExist($path);
    }

    /**
     * Приёмник-поток получает текст как есть после маскирования.
     */
    public function testStreamTarget(): void
    {
        $target = fopen('php://memory', 'w+b');
        self::assertIsResource($target);
        $log = new VerboseLog($target);

        fwrite($log->stream(), "Cookie: a=b\n");
        $log->flush();

        self::assertSame("Cookie: ***\n", (string) stream_get_contents($target, -1, 0));
    }

    /**
     * Журнал PSR-3 получает запись уровня debug с текстом в контексте.
     */
    public function testLoggerTarget(): void
    {
        $logger = new RecordingLogger();
        $log = new VerboseLog($logger);

        fwrite($log->stream(), "* Connected\n");
        $log->flush();

        self::assertSame([['debug', 'curl.verbose', ['output' => "* Connected\n"]]], $logger->records);
    }

    /**
     * Неподдерживаемый приёмник отклоняется.
     */
    public function testInvalidTarget(): void
    {
        $this->expectException(RequestException::class);
        $this->expectExceptionMessage('потоком, функцией или журналом PSR-3');

        new VerboseLog('not-a-function-name');
    }

    /**
     * Журнал с маскированием заменяет сырой поток отладки в опциях cURL.
     */
    public function testTuningOptions(): void
    {
        $debug = fopen('php://memory', 'w+b');
        self::assertIsResource($debug);
        $log = new VerboseLog(new RecordingLogger());
        $tuning = new Tuning(debug: $debug, verbose: $log);

        self::assertSame($log, $tuning->verbose());
        self::assertSame([CURLOPT_VERBOSE => true, CURLOPT_STDERR => $log->stream()], $tuning->toCurlOptions());
        self::assertNull((new Tuning())->verbose());
    }

    /**
     * Путь к временному файлу журнала.
     *
     * @param VerboseLog $log журнал
     *
     * @return string путь
     */
    private function path(VerboseLog $log): string
    {
        $meta = stream_get_meta_data($log->stream());

        return $meta['uri'] ?? '';
    }
}
