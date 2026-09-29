<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\Idn;
use CloudCastle\Curl\Uri;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Эталонные векторы RFC 3492 (раздел 7.1) и типичные домены.
 */
#[CoversClass(Idn::class)]
#[CoversClass(Uri::class)]
final class IdnTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function hosts(): iterable
    {
        yield 'arabic' => ['ليهمابتكلموشعربي؟', 'xn--egbpdaj6bu4bxfgehfvwxn'];

        yield 'chinese simplified' => ['他们为什么不说中文', 'xn--ihqwcrb4cv8a8dqg056pqjye'];

        yield 'chinese traditional' => ['他們爲什麽不說中文', 'xn--ihqwctvzc91f659drss3x8bo0yb'];

        yield 'czech' => ['Pročprostěnemluvíčesky', 'xn--proprostnemluvesky-uyb24dma41a'];

        yield 'hebrew' => ['למההםפשוטלאמדבריםעברית', 'xn--4dbcagdahymbxekheh6e0a7fei0b'];

        yield 'hindi' => ['यहलोगहिन्दीक्योंनहींबोलसकतेहैं', 'xn--i1baa7eci9glrd9b2ae1bj0hfcgg6iyaf8o0a1dig0cd'];

        yield 'japanese' => ['なぜみんな日本語を話してくれないのか', 'xn--n8jok5ay5dzabd5bym9f0cm5685rrjetr6pdxa'];

        yield 'korean' => [
            '세계의모든사람들이한국어를이해한다면얼마나좋을까',
            'xn--989aomsvi5e83db1d2a355cv1e0vak1dwrv93d5xbh15a0dt30a5jpsd879ccm6fea98c',
        ];

        yield 'russian' => ['почемужеонинеговорятпорусски', 'xn--b1abfaaepdrnnbgefbadotcwatmq2g4l'];

        yield 'spanish' => [
            'PorquénopuedensimplementehablarenEspañol',
            'xn--porqunopuedensimplementehablarenespaol-fmd56a',
        ];

        yield 'vietnamese' => ['TạisaohọkhôngthểchỉnóitiếngViệt', 'xn--tisaohkhngthchnitingvit-kjcr8268qyxafd2f1b9g'];

        yield 'japanese mixed 1' => ['3年B組金八先生', 'xn--3b-ww4c5e180e575a65lsy2b'];

        yield 'japanese mixed 2' => ['安室奈美恵-with-SUPER-MONKEYS', 'xn---with-super-monkeys-pc58ag80a8qai00g7n9n'];

        yield 'japanese mixed 3' => ['Hello-Another-Way-それぞれの場所', 'xn--hello-another-way--fc4qua05auwb3674vfr0b'];

        yield 'japanese mixed 4' => ['ひとつ屋根の下2', 'xn--2-u9tlzr9756bt3uc0v'];

        yield 'japanese mixed 5' => ['MajiでKoiする5秒前', 'xn--majikoi5-783gue6qz075azm5e'];

        yield 'japanese mixed 6' => ['パフィーdeルンバ', 'xn--de-jg4avhby1noc0d'];

        yield 'japanese mixed 7' => ['そのスピードで', 'xn--d9juau41awczczp'];

        yield 'russian domain' => ['пример.рф', 'xn--e1afmkfd.xn--p1ai'];

        yield 'german domain' => ['bücher.de', 'xn--bcher-kva.de'];

        yield 'uppercase unicode' => ['MÜNCHEN.de', 'xn--mnchen-3ya.de'];

        yield 'single character' => ['ü', 'xn--tda'];

        yield 'first non-ascii code point' => ["a\u{80}", 'xn--a-ba'];

        yield 'bias adaptation threshold' => ["\u{F955}abc\u{F954}", 'xn--abc-d91sb'];

        yield 'ascii untouched' => ['Example.COM', 'Example.COM'];
    }

    #[DataProvider('hosts')]
    public function testConvertsToAscii(string $host, string $expected): void
    {
        self::assertSame($expected, Idn::toAscii($host));
    }

    public function testUriParsesInternationalHost(): void
    {
        $uri = Uri::parse('https://ПРИМЕР.рф/путь');

        self::assertSame('xn--e1afmkfd.xn--p1ai', $uri->host());
    }

    public function testRelativeResolutionConvertsHost(): void
    {
        $uri = Uri::parse('https://example.com/a')->resolve('//bücher.de/b');

        self::assertSame('xn--bcher-kva.de', $uri->host());
    }
}
