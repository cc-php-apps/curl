<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Unit;

use CloudCastle\Curl\UriTemplate;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Примеры RFC 6570 (разделы 1.2 и 3.2) и граничные случаи.
 */
#[CoversClass(UriTemplate::class)]
final class UriTemplateTest extends TestCase
{
    private const VARIABLES = [
        'count' => ['one', 'two', 'three'],
        'dom' => ['example', 'com'],
        'dub' => 'me/too',
        'hello' => 'Hello World!',
        'half' => '50%',
        'var' => 'value',
        'who' => 'fred',
        'base' => 'http://example.com/home/',
        'path' => '/foo/bar',
        'list' => ['red', 'green', 'blue'],
        'keys' => ['semi' => ';', 'dot' => '.', 'comma' => ','],
        'v' => '6',
        'x' => '1024',
        'y' => '768',
        'empty' => '',
        'empty_keys' => [],
        'undef' => null,
        'flag' => true,
        'off' => false,
        'number' => 42,
        'pct' => '%41b',
        'holes' => ['a', ''],
        'ru' => 'привет',
        'sparse' => [1 => 'a', 5 => 'b'],
    ];

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function examples(): iterable
    {
        yield 'level 1 simple' => ['{var}', 'value'];

        yield 'level 1 encoded' => ['{hello}', 'Hello%20World%21'];

        yield 'level 1 empty' => ['O{empty}X', 'OX'];

        yield 'level 1 undefined' => ['O{undef}X', 'OX'];

        yield 'level 2 reserved' => ['{+var}', 'value'];

        yield 'level 2 reserved hello' => ['{+hello}', 'Hello%20World!'];

        yield 'level 2 reserved percent' => ['{+half}', '50%25'];

        yield 'level 2 simple base' => ['{base}index', 'http%3A%2F%2Fexample.com%2Fhome%2Findex'];

        yield 'level 2 reserved base' => ['{+base}index', 'http://example.com/home/index'];

        yield 'level 2 reserved empty' => ['O{+empty}X', 'OX'];

        yield 'level 2 reserved path' => ['{+path}/here', '/foo/bar/here'];

        yield 'level 2 query path' => ['here?ref={+path}', 'here?ref=/foo/bar'];

        yield 'level 2 mixed' => ['up{+path}{var}/here', 'up/foo/barvalue/here'];

        yield 'level 2 fragment' => ['{#var}', '#value'];

        yield 'level 2 fragment hello' => ['{#hello}', '#Hello%20World!'];

        yield 'level 2 fragment percent' => ['{#half}', '#50%25'];

        yield 'level 2 fragment empty' => ['foo{#empty}', 'foo#'];

        yield 'level 2 fragment undefined' => ['foo{#undef}', 'foo'];

        yield 'level 3 multiple' => ['map?{x,y}', 'map?1024,768'];

        yield 'level 3 multiple encoded' => ['{x,hello,y}', '1024,Hello%20World%21,768'];

        yield 'level 3 reserved multiple' => ['{+x,hello,y}', '1024,Hello%20World!,768'];

        yield 'level 3 reserved path x' => ['{+path,x}/here', '/foo/bar,1024/here'];

        yield 'level 3 fragment multiple' => ['{#x,hello,y}', '#1024,Hello%20World!,768'];

        yield 'level 3 fragment path x' => ['{#path,x}/here', '#/foo/bar,1024/here'];

        yield 'level 3 label' => ['X{.var}', 'X.value'];

        yield 'level 3 label multiple' => ['X{.x,y}', 'X.1024.768'];

        yield 'level 3 path segment' => ['{/var}', '/value'];

        yield 'level 3 path segments' => ['{/var,x}/here', '/value/1024/here'];

        yield 'level 3 path params' => ['{;x,y}', ';x=1024;y=768'];

        yield 'level 3 path params empty' => ['{;x,y,empty}', ';x=1024;y=768;empty'];

        yield 'level 3 query' => ['{?x,y}', '?x=1024&y=768'];

        yield 'level 3 query empty' => ['{?x,y,empty}', '?x=1024&y=768&empty='];

        yield 'level 3 continuation' => ['?fixed=yes{&x}', '?fixed=yes&x=1024'];

        yield 'level 3 continuation empty' => ['{&x,y,empty}', '&x=1024&y=768&empty='];

        yield 'level 4 prefix' => ['{var:3}', 'val'];

        yield 'level 4 prefix long' => ['{var:30}', 'value'];

        yield 'level 4 list' => ['{list}', 'red,green,blue'];

        yield 'level 4 list explode' => ['{list*}', 'red,green,blue'];

        yield 'level 4 keys' => ['{keys}', 'semi,%3B,dot,.,comma,%2C'];

        yield 'level 4 keys explode' => ['{keys*}', 'semi=%3B,dot=.,comma=%2C'];

        yield 'level 4 reserved prefix' => ['{+path:6}/here', '/foo/b/here'];

        yield 'level 4 reserved list' => ['{+list}', 'red,green,blue'];

        yield 'level 4 reserved list explode' => ['{+list*}', 'red,green,blue'];

        yield 'level 4 reserved keys' => ['{+keys}', 'semi,;,dot,.,comma,,'];

        yield 'level 4 reserved keys explode' => ['{+keys*}', 'semi=;,dot=.,comma=,'];

        yield 'level 4 fragment prefix' => ['{#path:6}/here', '#/foo/b/here'];

        yield 'level 4 fragment list' => ['{#list}', '#red,green,blue'];

        yield 'level 4 fragment list explode' => ['{#list*}', '#red,green,blue'];

        yield 'level 4 fragment keys' => ['{#keys}', '#semi,;,dot,.,comma,,'];

        yield 'level 4 fragment keys explode' => ['{#keys*}', '#semi=;,dot=.,comma=,'];

        yield 'level 4 label prefix' => ['X{.var:3}', 'X.val'];

        yield 'level 4 label list' => ['X{.list}', 'X.red,green,blue'];

        yield 'level 4 label list explode' => ['X{.list*}', 'X.red.green.blue'];

        yield 'level 4 label keys' => ['X{.keys}', 'X.semi,%3B,dot,.,comma,%2C'];

        yield 'level 4 label keys explode' => ['X{.keys*}', 'X.semi=%3B.dot=..comma=%2C'];

        yield 'level 4 path prefix' => ['{/var:1,var}', '/v/value'];

        yield 'level 4 path list' => ['{/list}', '/red,green,blue'];

        yield 'level 4 path list explode' => ['{/list*}', '/red/green/blue'];

        yield 'level 4 path list explode prefix' => ['{/list*,path:4}', '/red/green/blue/%2Ffoo'];

        yield 'level 4 path keys' => ['{/keys}', '/semi,%3B,dot,.,comma,%2C'];

        yield 'level 4 path keys explode' => ['{/keys*}', '/semi=%3B/dot=./comma=%2C'];

        yield 'level 4 params prefix' => ['{;hello:5}', ';hello=Hello'];

        yield 'level 4 params list' => ['{;list}', ';list=red,green,blue'];

        yield 'level 4 params list explode' => ['{;list*}', ';list=red;list=green;list=blue'];

        yield 'level 4 params keys' => ['{;keys}', ';keys=semi,%3B,dot,.,comma,%2C'];

        yield 'level 4 params keys explode' => ['{;keys*}', ';semi=%3B;dot=.;comma=%2C'];

        yield 'level 4 query prefix' => ['{?var:3}', '?var=val'];

        yield 'level 4 query list' => ['{?list}', '?list=red,green,blue'];

        yield 'level 4 query list explode' => ['{?list*}', '?list=red&list=green&list=blue'];

        yield 'level 4 query keys' => ['{?keys}', '?keys=semi,%3B,dot,.,comma,%2C'];

        yield 'level 4 query keys explode' => ['{?keys*}', '?semi=%3B&dot=.&comma=%2C'];

        yield 'level 4 continuation prefix' => ['{&var:3}', '&var=val'];

        yield 'level 4 continuation list' => ['{&list}', '&list=red,green,blue'];

        yield 'level 4 continuation list explode' => ['{&list*}', '&list=red&list=green&list=blue'];

        yield 'level 4 continuation keys' => ['{&keys}', '&keys=semi,%3B,dot,.,comma,%2C'];

        yield 'level 4 continuation keys explode' => ['{&keys*}', '&semi=%3B&dot=.&comma=%2C'];

        yield 'empty list is undefined' => ['a{?empty_keys*}b{/empty_keys}', 'ab'];

        yield 'booleans' => ['{flag},{off}', 'true,false'];

        yield 'integer' => ['{?number}', '?number=42'];

        yield 'reserved keeps pct-encoded triplet' => ['{+pct}', '%41b'];

        yield 'simple encodes percent' => ['{pct}', '%2541b'];

        yield 'params list with empty item' => ['{;holes*}', ';holes=a;holes'];

        yield 'query list with empty item' => ['{?holes*}', '?holes=a&holes='];

        yield 'multibyte prefix' => ['{ru:2}', '%D0%BF%D1%80'];

        yield 'invalid modifier is undefined' => ['[{var:3x}]', '[]'];

        yield 'leading asterisk is undefined' => ['[{*var}]', '[]'];

        yield 'sparse integer keys' => ['{sparse}', '1,a,5,b'];

        yield 'no expressions' => ['/plain/path', '/plain/path'];

        yield 'all undefined in expression' => ['/a{/undef,empty_keys}', '/a'];
    }

    #[DataProvider('examples')]
    public function testExpandsTemplate(string $template, string $expected): void
    {
        self::assertSame($expected, UriTemplate::expand($template, self::VARIABLES));
    }
}
