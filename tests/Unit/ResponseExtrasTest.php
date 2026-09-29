<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Exception\HttpStatusException;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Timing;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Response::class)]
#[CoversClass(HttpStatusException::class)]
final class ResponseExtrasTest extends TestCase
{
    /**
     * @param array<string, mixed> $info
     */
    private function response(
        int $status,
        string $url = 'https://user:secret@example.com/x',
        array $info = [],
    ): Response {
        return new Response(
            $status,
            'Reason',
            new Headers(['X' => 'y']),
            'body',
            new Timing(total: 1.5),
            $url,
            '/tmp/s',
            $info,
        );
    }

    public function testInfoAndDefaults(): void
    {
        $bare = new Response(200, 'OK', new Headers(), '');

        self::assertSame([], $bare->info());
        self::assertSame([], $bare->certificates());
        self::assertSame([], $bare->redirects());
        self::assertSame(['primary_ip' => '1.2.3.4'], $this->response(200, info: ['primary_ip' => '1.2.3.4'])->info());
    }

    public function testCertificatesKeepOnlyNonEmptyArrays(): void
    {
        $response = $this->response(
            200,
            info: ['certinfo' => [['Subject' => 'CN=a'], 'junk', [], ['Subject' => 'CN=b']]],
        );

        self::assertSame([['Subject' => 'CN=a'], ['Subject' => 'CN=b']], $response->certificates());
        self::assertSame([], $this->response(200, info: ['certinfo' => 'not-a-list'])->certificates());
    }

    public function testWithRedirectsCopiesEverything(): void
    {
        $original = $this->response(201, info: ['a' => 1]);
        $copy = $original->withRedirects(['https://a/', 'https://b/']);

        self::assertNotSame($original, $copy);
        self::assertSame([], $original->redirects());
        self::assertSame(['https://a/', 'https://b/'], $copy->redirects());
        self::assertSame(201, $copy->status());
        self::assertSame('Reason', $copy->reason());
        self::assertSame('y', $copy->header('X'));
        self::assertSame('body', $copy->body());
        self::assertSame(1.5, $copy->timing()->total());
        self::assertSame($original->effectiveUrl(), $copy->effectiveUrl());
        self::assertSame('/tmp/s', $copy->sinkPath());
        self::assertSame(['a' => 1], $copy->info());
    }

    public function testDecodeWith(): void
    {
        self::assertSame('BODY', $this->response(200)->decodeWith(strtoupper(...)));
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function successfulStatuses(): iterable
    {
        yield '200' => [200];

        yield '304' => [304];

        yield '399' => [399];
    }

    #[DataProvider('successfulStatuses')]
    public function testThrowIfErrorPassesNonErrors(int $status): void
    {
        $response = $this->response($status);

        self::assertSame($response, $response->throwIfError());
    }

    public function testClientErrorThrowsWithRedactedUrl(): void
    {
        $response = $this->response(400);

        try {
            $response->throwIfError();
            self::fail('Ожидалось исключение');
        } catch (HttpStatusException $e) {
            self::assertSame($response, $e->response());
            self::assertSame(400, $e->getCode());
            self::assertTrue($e->isClientError());
            self::assertFalse($e->isServerError());
            self::assertSame('Сервер ответил ошибкой HTTP 400 Reason (https://***@example.com/x).', $e->getMessage());
            self::assertStringNotContainsString('secret', $e->getMessage());
        }
    }

    public function testServerErrorWithoutUrl(): void
    {
        $e = HttpStatusException::fromResponse($this->response(503, ''));

        self::assertSame('Сервер ответил ошибкой HTTP 503 Reason.', $e->getMessage());
        self::assertTrue($e->isServerError());
        self::assertFalse($e->isClientError());
    }
}
