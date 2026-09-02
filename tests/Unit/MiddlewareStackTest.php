<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Contract\MiddlewareInterface;
use CloudCastle\Curl\Handler\MockHandler;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\MiddlewareStack;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Timing;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(MiddlewareStack::class)]
final class MiddlewareStackTest extends TestCase
{
    private function tagging(string $tag, string &$log): MiddlewareInterface
    {
        return new class ($tag, $log) implements MiddlewareInterface {
            public function __construct(private readonly string $tag, private string &$log)
            {
            }

            #[\Override]
            public function process(Request $request, callable $next): Response
            {
                $this->log .= $this->tag . '>';
                $response = $next($request);
                $this->log .= '<' . $this->tag;

                return $response;
            }
        };
    }

    private function handler(): MockHandler
    {
        return new MockHandler([new Response(200, 'OK', new Headers(), '', new Timing(), '')]);
    }

    public function testEmptyStackCallsHandlerDirectly(): void
    {
        $pipeline = (new MiddlewareStack())->resolve($this->handler());

        self::assertSame(200, $pipeline(new Request('GET', Uri::parse('https://x/')))->status());
    }

    public function testFirstMiddlewareIsOutermost(): void
    {
        $log = '';
        $stack = new MiddlewareStack($this->tagging('A', $log), $this->tagging('B', $log));

        $stack->resolve($this->handler())(new Request('GET', Uri::parse('https://x/')));

        self::assertSame('A>B><B<A', $log);
    }

    public function testPushAddsInnerMiddleware(): void
    {
        $log = '';
        $stack = (new MiddlewareStack($this->tagging('A', $log)))->push($this->tagging('B', $log));

        $stack->resolve($this->handler())(new Request('GET', Uri::parse('https://x/')));

        self::assertSame('A>B><B<A', $log);
    }

    public function testPushIsImmutable(): void
    {
        $log = '';
        $base = new MiddlewareStack($this->tagging('A', $log));
        $base->push($this->tagging('B', $log));

        $base->resolve($this->handler())(new Request('GET', Uri::parse('https://x/')));

        self::assertSame('A><A', $log);
    }
}
