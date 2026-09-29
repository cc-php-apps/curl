<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\EventSource\EventStreamParser;
use CloudCastle\Curl\EventSource\ServerSentEvent;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(EventStreamParser::class)]
#[CoversClass(ServerSentEvent::class)]
final class EventStreamParserTest extends TestCase
{
    public function testParsesCompleteEvent(): void
    {
        $parser = new EventStreamParser();
        $events = $parser->push("event: update\nid: 42\nretry: 1500\ndata: first\ndata: second\n\n");

        self::assertCount(1, $events);
        self::assertSame('first' . "\n" . 'second', $events[0]->data());
        self::assertSame('update', $events[0]->type());
        self::assertSame('42', $events[0]->eventId());
        self::assertSame(1500, $events[0]->retry());
        self::assertSame('42', $parser->lastEventId());
        self::assertSame(1500, $parser->retry());
    }

    public function testDefaultsForPlainMessage(): void
    {
        $parser = new EventStreamParser();
        $event = $parser->push("data:no-space\n\n")[0];

        self::assertSame('no-space', $event->data());
        self::assertSame('message', $event->type());
        self::assertSame('', $event->eventId());
        self::assertNull($event->retry());
        self::assertSame('', $parser->lastEventId());
        self::assertNull($parser->retry());
    }

    public function testOnlyOneLeadingSpaceIsStripped(): void
    {
        $event = (new EventStreamParser())->push("data:  two spaces\n\n")[0];

        self::assertSame(' two spaces', $event->data());
    }

    public function testHandlesChunksSplitAnywhere(): void
    {
        $parser = new EventStreamParser();
        $stream = "data: hello\r\nevent: greet\r\n\r\ndata: bye\r\n\r\n";
        $events = [];

        foreach (str_split($stream) as $byte) {
            array_push($events, ...$parser->push($byte));
        }

        self::assertCount(2, $events);
        self::assertSame('hello', $events[0]->data());
        self::assertSame('greet', $events[0]->type());
        self::assertSame('bye', $events[1]->data());
        self::assertSame('message', $events[1]->type());
    }

    public function testSeveralEventsInOneChunkWithCrLf(): void
    {
        $events = (new EventStreamParser())->push("data: a\r\ndata: b\r\n\r\nevent: e\r\ndata: c\r\n\r\n");

        self::assertCount(2, $events);
        self::assertSame("a\nb", $events[0]->data());
        self::assertSame('c', $events[1]->data());
        self::assertSame('e', $events[1]->type());
    }

    public function testValueMayContainColons(): void
    {
        $event = (new EventStreamParser())->push("data: a:b: c\n\n")[0];

        self::assertSame('a:b: c', $event->data());
    }

    public function testCarriageReturnOnlyLineEndings(): void
    {
        $events = (new EventStreamParser())->push("data: a\rdata: b\r\rdata: c\r");

        self::assertCount(1, $events);
        self::assertSame("a\nb", $events[0]->data());
    }

    public function testTrailingCarriageReturnWaitsForNextChunk(): void
    {
        $parser = new EventStreamParser();

        self::assertSame([], $parser->push("data: x\r"));
        self::assertSame([], $parser->push("\n"));
        self::assertCount(1, $parser->push("\r\n"));
    }

    public function testCommentsUnknownFieldsAndEmptyEventsAreIgnored(): void
    {
        $parser = new EventStreamParser();
        $events = $parser->push(": keep-alive\nfoo: bar\nevent: lonely\n\ndata: real\n\n");

        self::assertCount(1, $events);
        self::assertSame('real', $events[0]->data());
        self::assertSame('message', $events[0]->type());
    }

    public function testFieldWithoutColonHasEmptyValue(): void
    {
        $events = (new EventStreamParser())->push("data\ndata\n\n");

        self::assertSame("\n", $events[0]->data());
    }

    public function testIdWithNullByteAndInvalidRetryAreIgnored(): void
    {
        $parser = new EventStreamParser();
        $parser->push("id: good\nretry: 2000\ndata: 1\n\n");
        $events = $parser->push("id: ba\0d\nretry: 12a\ndata: 2\n\n");

        self::assertSame('good', $events[0]->eventId());
        self::assertSame(2000, $events[0]->retry());
    }

    public function testIncompleteEventIsKeptUntilBlankLine(): void
    {
        $parser = new EventStreamParser();

        self::assertSame([], $parser->push('data: par'));
        self::assertSame([], $parser->push("tial\n"));
        self::assertSame('partial', $parser->push("\n")[0]->data());
    }

    public function testEmptyIdResetsLastEventId(): void
    {
        $parser = new EventStreamParser();
        $parser->push("id: 1\ndata: a\n\n");
        $event = $parser->push("id\ndata: b\n\n")[0];

        self::assertSame('', $event->eventId());
    }
}
