<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Auth;
use CloudCastle\Curl\Body;
use CloudCastle\Curl\Exception\TooManyRedirectsException;
use CloudCastle\Curl\Handler\MockHandler;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Middleware\RedirectMiddleware;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\RequestOptions;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Timing;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(RedirectMiddleware::class)]
final class RedirectMiddlewareTest extends TestCase
{
    private function redirect(int $status, string $location): Response
    {
        return new Response($status, 'R', new Headers(['Location' => $location]), '', new Timing(), '');
    }

    private function ok(): Response
    {
        return new Response(200, 'OK', new Headers(), 'done', new Timing(), '');
    }

    /**
     * @return array{Response, list<Request>}
     */
    private function dispatch(Request $request, MockHandler $handler): array
    {
        $response = (new RedirectMiddleware())->process(
            $request,
            static fn (Request $r): Response => $handler->handle($r),
        );

        return [$response, $handler->received()];
    }

    /**
     * @param non-empty-string $method
     */
    private function request(
        string $method = 'GET',
        ?Body $body = null,
        ?Auth $auth = null,
        ?RequestOptions $options = null,
    ): Request {
        return new Request(
            $method,
            Uri::parse('https://example.com/start'),
            new Headers(),
            $body,
            $auth,
            $options ?? new RequestOptions(),
        );
    }

    public function testFollowsRelativeRedirect(): void
    {
        $handler = new MockHandler([$this->redirect(302, '/next'), $this->ok()]);
        [$response, $received] = $this->dispatch($this->request(), $handler);

        self::assertSame(200, $response->status());
        self::assertSame('https://example.com/next', (string) $received[1]->uri());
    }

    public function testReturnsWhenNotRedirect(): void
    {
        $handler = new MockHandler([$this->ok()]);
        [$response, $received] = $this->dispatch($this->request(), $handler);

        self::assertSame(200, $response->status());
        self::assertCount(1, $received);
    }

    public function testReturnsRedirectWithoutLocation(): void
    {
        $handler = new MockHandler([new Response(302, 'R', new Headers(), '', new Timing(), '')]);
        [$response] = $this->dispatch($this->request(), $handler);

        self::assertSame(302, $response->status());
    }

    public function testDisabledRedirectsReturnImmediately(): void
    {
        $handler = new MockHandler([$this->redirect(302, '/next')]);
        $options = (new RequestOptions())->with(followRedirects: false);
        [$response] = $this->dispatch($this->request('GET', null, null, $options), $handler);

        self::assertSame(302, $response->status());
    }

    public function testTooManyRedirectsAtExactLimit(): void
    {
        $handler = new MockHandler([
            $this->redirect(302, '/a'),
            $this->redirect(302, '/b'),
            $this->ok(),
        ]);

        $this->expectException(TooManyRedirectsException::class);
        $this->dispatch($this->request('GET', null, null, (new RequestOptions())->with(maxRedirects: 1)), $handler);
    }

    public function testAllowsUpToLimit(): void
    {
        $handler = new MockHandler([$this->redirect(302, '/a'), $this->ok()]);
        $options = (new RequestOptions())->with(maxRedirects: 1);
        [$response] = $this->dispatch($this->request('GET', null, null, $options), $handler);

        self::assertSame(200, $response->status());
    }

    public function testPostBecomesGetOn301And302And303(): void
    {
        foreach ([301, 302, 303] as $status) {
            $handler = new MockHandler([$this->redirect($status, '/result'), $this->ok()]);
            [, $received] = $this->dispatch($this->request('POST', Body::raw('data', 'text/plain')), $handler);

            self::assertSame('GET', $received[1]->method(), "статус {$status}");
            self::assertNull($received[1]->body()->postFields(), "статус {$status}");
            self::assertFalse($received[1]->headers()->has('Content-Type'), "статус {$status}");
        }
    }

    public function testPutKeepsMethodAndBodyOn307(): void
    {
        $handler = new MockHandler([$this->redirect(307, '/result'), $this->ok()]);
        [, $received] = $this->dispatch($this->request('PUT', Body::raw('data')), $handler);

        self::assertSame('PUT', $received[1]->method());
        self::assertSame('data', $received[1]->body()->postFields());
    }

    public function testStripsCredentialsOnCrossHostRedirect(): void
    {
        $handler = new MockHandler([$this->redirect(302, 'https://evil.test/x'), $this->ok()]);
        $request = new Request(
            'GET',
            Uri::parse('https://example.com/start'),
            new Headers(['Authorization' => 'Bearer t', 'Cookie' => 'a=1']),
            null,
            Auth::bearer('t'),
        );

        [, $received] = $this->dispatch($request, $handler);

        self::assertFalse($received[1]->headers()->has('Authorization'));
        self::assertFalse($received[1]->headers()->has('Cookie'));
        self::assertNull($received[1]->auth());
    }

    public function testKeepsCredentialsOnSameHostRedirect(): void
    {
        $handler = new MockHandler([$this->redirect(302, 'https://example.com/x'), $this->ok()]);
        $request = new Request(
            'GET',
            Uri::parse('https://example.com/start'),
            new Headers(['Authorization' => 'Bearer t']),
            null,
            Auth::bearer('t'),
        );

        [, $received] = $this->dispatch($request, $handler);

        self::assertTrue($received[1]->headers()->has('Authorization'));
    }

    public function testAddsRefererByDefault(): void
    {
        $handler = new MockHandler([$this->redirect(302, '/next'), $this->ok()]);
        [, $received] = $this->dispatch($this->request(), $handler);

        self::assertSame('https://example.com/start', $received[1]->headers()->first('Referer'));
    }

    public function testNoRefererWhenDisabled(): void
    {
        $handler = new MockHandler([$this->redirect(302, '/next'), $this->ok()]);
        $options = (new RequestOptions())->with(autoReferer: false);
        [, $received] = $this->dispatch($this->request('GET', null, null, $options), $handler);

        self::assertFalse($received[1]->headers()->has('Referer'));
    }

    public function testKeepsCredentialsWhenStrippingDisabled(): void
    {
        $handler = new MockHandler([$this->redirect(302, 'https://evil.test/x'), $this->ok()]);
        $options = (new RequestOptions())->with(stripAuthOnRedirect: false);
        $request = new Request(
            'GET',
            Uri::parse('https://example.com/start'),
            new Headers(['Authorization' => 'Bearer t']),
            null,
            Auth::bearer('t'),
            $options,
        );

        [, $received] = $this->dispatch($request, $handler);

        self::assertTrue($received[1]->headers()->has('Authorization'));
    }
}
