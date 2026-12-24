<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Css;

use Bjnstnkvc\Mjml\Css\Syntax;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class SyntaxTest extends TestCase
{
    /**
     * @param  list<string>  $expected
     */
    #[Test]
    #[DataProvider('lists')]
    public function it_splits_css_outside_of_strings_and_brackets(string $css, string $character, array $expected): void
    {
        $this->assertSame($expected, Syntax::split($css, $character));
    }

    #[Test]
    #[DataProvider('negations')]
    public function it_writes_a_negation_for_each_selector_of_a_list(string $selector, string $expected): void
    {
        $this->assertSame($expected, Syntax::splitNegations($selector));
    }

    #[Test]
    #[DataProvider('comments')]
    public function it_leaves_out_comments(string $css, string $expected): void
    {
        $this->assertSame($expected, Syntax::withoutComments($css));
    }

    /**
     * CSS, the character to split it at and the pieces.
     *
     * @return array<string, array{string, string, list<string>}>
     */
    public static function lists(): array
    {
        return [
            'nothing' => ['', ',', []],
            'spaces and empty pieces' => [' a , ,b, ', ',', ['a', 'b']],
            'strings' => ['[title="a, b"], \'c, d\'', ',', ['[title="a, b"]', "'c, d'"]],
            'escaped quote' => ['"a\", b", c', ',', ['"a\", b"', 'c']],
            'brackets in brackets' => ['a:not(:is(b, c), d), e', ',', ['a:not(:is(b, c), d)', 'e']],
            'brackets in a string' => ['a:not([title=")"], b), c', ',', ['a:not([title=")"], b)', 'c']],
            'attribute without quotes' => ['[title=a,b], c', ',', ['[title=a,b]', 'c']],
            'address' => ['src: url(data:image/png;base64,AA); color: red', ';', ['src: url(data:image/png;base64,AA)', 'color: red']],
        ];
    }

    /**
     * Selectors and the same ones with a single selector in each negation.
     *
     * @return array<string, array{string, string}>
     */
    public static function negations(): array
    {
        return [
            'none' => ['a:is(.b, .c)', 'a:is(.b, .c)'],
            'one selector' => ['a:not( .b )', 'a:not( .b )'],
            'nothing in it' => ['a:not()', 'a:not()'],
            'list' => ['a:not(.b, .c) > d', 'a:not(.b):not(.c) > d'],
            'several lists' => ['a:not(.b, .c) d:not(e, f)', 'a:not(.b):not(.c) d:not(e):not(f)'],
            'upper case' => ['a:NOT(.b, .c)', 'a:not(.b):not(.c)'],
            'list in a list' => [':is(a:not(.b, .c), d)', ':is(a:not(.b):not(.c), d)'],
            'brackets in a list' => ['a:not(:is(b, c), d)', 'a:not(:is(b, c)):not(d)'],
            'attribute in a list' => ['a:not([title="b, c"], .d)', 'a:not([title="b, c"]):not(.d)'],
            'in an attribute' => ['[title=":not(a, b)"]', '[title=":not(a, b)"]'],
        ];
    }

    /**
     * CSS with comments and without them.
     *
     * @return array<string, array{string, string}>
     */
    public static function comments(): array
    {
        return [
            'none' => ['a { color: red; }', 'a { color: red; }'],
            'several' => ['/* a */b/* c */', ' b '],
            'over several lines' => ["a/*\n*\n*/b", 'a b'],
            'in a string' => ['content: "/* a */"', 'content: "/* a */"'],
            'without an end' => ['a /* b', 'a  '],
        ];
    }
}
