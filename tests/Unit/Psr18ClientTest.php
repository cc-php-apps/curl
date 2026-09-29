<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Client;
use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\Exception\RequestException;
use CloudCastle\Curl\Handler\MockHandler;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\HttpVersion;
use CloudCastle\Curl\Psr18\NetworkError;
use CloudCastle\Curl\Psr18\Psr18Client;
use CloudCastle\Curl\Psr18\RequestError;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Timing;
use CloudCastle\Http\Response\ResponseFactory;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Request as PsrRequest;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Client\RequestExceptionInterface;

#[CoversClass(Psr18Client::class)]
#[CoversClass(NetworkError::class)]
#[CoversClass(RequestError::class)]
final class Psr18ClientTest extends TestCase
{
    public function testRequestAndResponseAreConverted(): void
    {
        $handler = new MockHandler([
            new Response(201, 'Created', new Headers(['X-A' => ['1', '2']]), 'body', new Timing(), ''),
        ]);
        $client = $this->client($handler);

        $request = new PsrRequest('post', 'https://example.com/p?q=1', ['X-B' => 'v', '123' => 'n'], 'payload', '2');
        $response = $client->sendRequest($request);

        self::assertSame(201, $response->getStatusCode());
        self::assertSame('Created', $response->getReasonPhrase());
        self::assertSame(['1', '2'], $response->getHeader('X-A'));
        self::assertSame('body', (string) $response->getBody());

        $sent = $handler->lastRequest();
        self::assertNotNull($sent);
        self::assertSame('POST', $sent->method());
        self::assertSame('https://example.com/p?q=1', (string) $sent->uri());
        self::assertSame('payload', $sent->body()->postFields());
        self::assertSame('cloud-castle/curl', $sent->headers()->first('User-Agent'));
        self::assertSame('v', $sent->headers()->first('X-B'));
        self::assertSame('n', $sent->headers()->first('123'));
        self::assertSame(HttpVersion::Http2, $sent->options()->httpVersion());
    }

    public function testEmptyBodyAndUnknownVersion(): void
    {
        $handler = new MockHandler([new Response(200, 'OK', new Headers(), '', new Timing(), '')]);

        $this->client($handler)->sendRequest(new PsrRequest('GET', 'https://example.com/', [], null, '9'));

        $sent = $handler->lastRequest();
        self::assertNotNull($sent);
        self::assertNull($sent->body()->postFields());
        self::assertSame(HttpVersion::Default, $sent->options()->httpVersion());
    }

    public function testMethodIsNormalized(): void
    {
        $handler = new MockHandler([
            new Response(200, 'OK', new Headers(), '', new Timing(), ''),
            new Response(200, 'OK', new Headers(), '', new Timing(), ''),
        ]);
        $client = $this->client($handler);

        $client->sendRequest($this->withRawMethod('patch'));
        self::assertSame('PATCH', $this->sentMethod($handler));

        $client->sendRequest($this->withRawMethod(''));
        self::assertSame('GET', $this->sentMethod($handler));
    }

    public function testNetworkFailureIsNetworkError(): void
    {
        $failure = new NetworkException('down');
        $request = new PsrRequest('GET', 'https://example.com/');

        try {
            $this->client(new MockHandler([$failure]))->sendRequest($request);
            self::fail('Ожидалась сетевая ошибка.');
        } catch (NetworkExceptionInterface $e) {
            self::assertInstanceOf(NetworkError::class, $e);
            self::assertSame('down', $e->getMessage());
            self::assertSame($request, $e->getRequest());
            self::assertSame($failure, $e->getPrevious());
        }
    }

    public function testOtherFailureIsRequestError(): void
    {
        $failure = new RequestException('bad');
        $request = new PsrRequest('GET', 'https://example.com/');

        try {
            $this->client(new MockHandler([$failure]))->sendRequest($request);
            self::fail('Ожидалась ошибка запроса.');
        } catch (RequestExceptionInterface $e) {
            self::assertInstanceOf(RequestError::class, $e);
            self::assertSame('bad', $e->getMessage());
            self::assertSame($request, $e->getRequest());
            self::assertSame($failure, $e->getPrevious());
        }
    }

    public function testForeignExceptionsPassThrough(): void
    {
        $this->expectException(\DomainException::class);
        $this->client(new MockHandler([new \DomainException('x')]))->sendRequest(
            new PsrRequest('GET', 'https://example.com/'),
        );
    }

    public function testDiscoverPicksFirstValidPair(): void
    {
        $handler = new MockHandler([new Response(200, 'OK', new Headers(), 'ok', new Timing(), '')]);
        $candidates = [
            ['Missing\\ResponseFactory', 'Missing\\StreamFactory'],
            [ResponseFactory::class, \stdClass::class],
            [\stdClass::class, HttpFactory::class],
            [HttpFactory::class, HttpFactory::class],
        ];

        $response = Psr18Client::discover(new Client($handler), $candidates)->sendRequest(
            new PsrRequest('GET', 'https://example.com/'),
        );

        self::assertInstanceOf(GuzzleResponse::class, $response);
        self::assertSame('ok', (string) $response->getBody());
    }

    public function testDiscoverDefaultsToInstalledFactoryAndClient(): void
    {
        $factory = (new \ReflectionProperty(Psr18Client::class, 'responseFactory'))->getValue(Psr18Client::discover());

        self::assertInstanceOf(ResponseFactory::class, $factory);
    }

    public function testDiscoverFailsWithoutFactories(): void
    {
        $this->expectException(\LogicException::class);
        Psr18Client::discover(null, [['Missing\\A', 'Missing\\B']]);
    }

    private function sentMethod(MockHandler $handler): string
    {
        $request = $handler->lastRequest();
        self::assertNotNull($request);

        return $request->method();
    }

    private function withRawMethod(string $method): PsrRequest
    {
        $request = new PsrRequest('GET', 'https://example.com/');
        (new \ReflectionProperty(PsrRequest::class, 'method'))->setValue($request, $method);

        return $request;
    }

    private function client(MockHandler $handler): Psr18Client
    {
        return new Psr18Client(new Client($handler), new HttpFactory(), new HttpFactory());
    }
}
