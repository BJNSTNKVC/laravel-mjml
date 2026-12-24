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
