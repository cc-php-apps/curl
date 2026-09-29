<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Body;
use CloudCastle\Curl\Exception\JsonException;
use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\Har\HarExporter;
use CloudCastle\Curl\Har\HarHandler;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Middleware\HistoryMiddleware;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Security\Redactor;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(HarExporter::class)]
#[CoversClass(HarHandler::class)]
final class HarTest extends TestCase
{
    public function testExportRedactsAndDescribesEntries(): void
    {
        $history = $this->history([0.5, 0.50123456, 2.0, 3.0]);
        $request = new Request(
            'POST',
            Uri::parse('https://user:pw@example.com/p?token=sec&n%41me=%20b&&flag'),
            new Headers(['Authorization' => 'Bearer x', 'X-Trace' => 'id-sec', 'X-Multi' => ['1', '2']]),
            Body::raw('data'),
        );
        $response = new Response(201, 'Created', new Headers([
            'Content-Type' => 'text/plain',
            'Location' => '/next',
            'Set-Cookie' => 's=1',
        ]), 'привет/');
        $history->process($request, static fn (): Response => $response);

        try {
            $history->process($request, $this->throwing(new NetworkException('down')));
        } catch (NetworkException) {
        }

        $har = (new HarExporter((new Redactor())->withSecret('sec')))->export($history);

        self::assertStringContainsString("{\n    \"log\": {", $har);
        self::assertStringContainsString('"text": "привет/"', $har);
        self::assertStringContainsString('"cache": {}', $har);
        self::assertSame(['log' => [
            'version' => '1.2',
            'creator' => ['name' => 'cloud-castle/curl', 'version' => '2'],
            'entries' => [[
                'startedDateTime' => '1970-01-01T00:00:00.500+00:00',
                'time' => 1.235,
                'request' => [
                    'method' => 'POST',
                    'url' => 'https://***@example.com/p?token=***&n%41me=%20b&&flag',
                    'httpVersion' => 'HTTP/1.1',
                    'cookies' => [],
                    'headers' => [
                        ['name' => 'Authorization', 'value' => '***'],
                        ['name' => 'X-Trace', 'value' => 'id-***'],
                        ['name' => 'X-Multi', 'value' => '1'],
                        ['name' => 'X-Multi', 'value' => '2'],
                    ],
                    'queryString' => [
                        ['name' => 'token', 'value' => '***'],
                        ['name' => 'nAme', 'value' => ' b'],
                        ['name' => 'flag', 'value' => ''],
                    ],
                    'headersSize' => -1,
                    'bodySize' => 4,
                ],
                'response' => [
                    'status' => 201,
                    'statusText' => 'Created',
                    'httpVersion' => 'HTTP/1.1',
                    'cookies' => [],
                    'headers' => [
                        ['name' => 'Content-Type', 'value' => 'text/plain'],
                        ['name' => 'Location', 'value' => '/next'],
                        ['name' => 'Set-Cookie', 'value' => '***'],
                    ],
                    'content' => ['size' => 13, 'mimeType' => 'text/plain', 'text' => 'привет/'],
                    'redirectURL' => '/next',
                    'headersSize' => -1,
                    'bodySize' => 13,
                ],
                'cache' => [],
                'timings' => ['send' => 0, 'wait' => 1.235, 'receive' => 0],
            ]],
        ]], json_decode($har, true, flags: JSON_THROW_ON_ERROR));
    }

    public function testExportRejectsInvalidUtf8(): void
    {
        $history = $this->history([1.0, 2.0]);
        $response = new Response(200, 'OK', new Headers(), "\xB1");
        $history->process(new Request('GET', Uri::parse('https://example.com/')), static fn (): Response => $response);

        $this->expectException(JsonException::class);
        (new HarExporter())->export($history);
    }

    public function testExportedArchiveIsReplayed(): void
    {
        $history = $this->history([1.0, 2.0, 3.0, 4.0, 5.0, 6.0]);
        $request = new Request('GET', Uri::parse('https://example.com/a'));
        $history->process(
            $request,
            static fn (): Response => new Response(200, 'OK', new Headers(['X-N' => '1']), 'first'),
        );
        $history->process($request, static fn (): Response => new Response(503, 'Busy', new Headers(), 'second'));
        $history->process($request, static fn (): Response => new Response(200, 'OK', new Headers(), 'third'));

        $handler = new HarHandler((new HarExporter())->export($history));
        $first = $handler->handle($request);
        $second = $handler->handle($request);

        self::assertSame(
            [200, 'OK', 'first', '1'],
            [$first->status(), $first->reason(), $first->body(), $first->header('X-N')],
        );
        self::assertSame([503, 'Busy', 'second'], [$second->status(), $second->reason(), $second->body()]);
        self::assertSame('third', $handler->handle($request)->body());
        self::assertSame('third', $handler->handle($request)->body());
    }

    public function testMinimalAndEncodedEntries(): void
    {
        $har = json_encode(['log' => ['entries' => [
            ['request' => ['method' => 'get', 'url' => 'https://example.com/min'], 'response' => ['status' => 204]],
            [
                'request' => ['method' => 'POST', 'url' => 'https://example.com/b64'],
                'response' => ['status' => 200, 'content' => ['text' => base64_encode('bin'), 'encoding' => 'base64']],
            ],
            [
                'request' => ['method' => 'PUT', 'url' => 'https://example.com/bad'],
                'response' => ['status' => 200, 'content' => ['text' => '***', 'encoding' => 'base64']],
            ],
            [
                'request' => ['method' => 'PATCH', 'url' => 'https://example.com/plain'],
                'response' => ['status' => 200, 'content' => ['text' => 'aGk=']],
            ],
        ]]], JSON_THROW_ON_ERROR);
        $handler = new HarHandler($har);

        $minimal = $handler->handle(new Request('GET', Uri::parse('https://example.com/min')));
        self::assertSame(
            [204, '', '', []],
            [$minimal->status(), $minimal->reason(), $minimal->body(), $minimal->headers()->all()],
        );
        self::assertSame('bin', $handler->handle(new Request('POST', Uri::parse('https://example.com/b64')))->body());
        self::assertSame('', $handler->handle(new Request('PUT', Uri::parse('https://example.com/bad')))->body());
        self::assertSame(
            'aGk=',
            $handler->handle(new Request('PATCH', Uri::parse('https://example.com/plain')))->body(),
        );
    }

    public function testUnknownRequestFails(): void
    {
        $this->expectException(NetworkException::class);
        $this->expectExceptionMessage('GET https://example.com/x');
        (new HarHandler('{}'))->handle(new Request('GET', Uri::parse('https://example.com/x')));
    }

    public function testInvalidJsonFails(): void
    {
        $this->expectException(JsonException::class);
        new HarHandler('{');
    }

    public function testFromFile(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'har');
        file_put_contents(
            $path,
            '{"log":{"entries":[{"request":{"method":"GET","url":"https://example.com/"},"response":{"status":200}}]}}',
        );

        $handler = HarHandler::fromFile($path);
        unlink($path);

        self::assertSame(200, $handler->handle(new Request('GET', Uri::parse('https://example.com/')))->status());
    }

    public function testFromMissingFileFails(): void
    {
        $this->expectException(NetworkException::class);
        HarHandler::fromFile(sys_get_temp_dir() . '/missing-' . bin2hex(random_bytes(4)) . '.har');
    }

    /**
     * @param list<float> $times
     */
    private function history(array $times): HistoryMiddleware
    {
        return new HistoryMiddleware(10, static function () use (&$times): float {
            return (float) array_shift($times);
        });
    }

    /**
     * @return \Closure(): never
     */
    private function throwing(\Throwable $error): \Closure
    {
        return static function () use ($error): never {
            throw $error;
        };
    }
}
