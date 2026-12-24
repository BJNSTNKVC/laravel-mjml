<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Css;

use Bjnstnkvc\Mjml\Css\Rule;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class RuleTest extends TestCase
{
    /**
     * @param  list<string>  $expected
     */
    #[Test]
    #[DataProvider('stylesheets')]
    public function it_reads_the_selectors_of_a_stylesheet(string $css, array $expected): void
    {
        $selectors = Collection::make(Rule::parse($css))
            ->map(fn (Rule $rule): string => $rule->selector)
            ->all();

        $this->assertSame($expected, $selectors);
    }

    #[Test]
    public function it_gives_every_selector_the_declarations(): void
    {
        [$first, $second] = Rule::parse('a, .b { color: red; }');

        $this->assertSame('red', $first->declarations[0]->value);
        $this->assertSame('red', $second->declarations[0]->value);
        $this->assertSame([0, 0, 0, 1, 0, 0], $first->declarations[0]->weight);
        $this->assertSame([0, 0, 1, 0, 0, 0], $second->declarations[0]->weight);
    }

    /**
     * Stylesheets with the selectors of the rules in them.
     *
     * @return array<string, array{string, list<string>}>
     */
    public static function stylesheets(): array
    {
        return [
            'nothing' => ['', []],
            'compact' => ['a{color:red}b{color:red}', ['a', 'b']],
            'spread out' => ["\na\n{\n  color: red;\n}\n\nb > i\n{\n}\n", ['a', 'b > i']],
            'list' => ['a, b:not(.c, .d), [title="e, f"] {}', ['a', 'b:not(.c, .d)', '[title="e, f"]']],
            'comments' => ['/* a {} */ b /* , c */ { /* } */ } d {}', ['b', 'd']],
            'braces in a string' => ['a { content: "}"; } b[title="{"] {}', ['a', 'b[title="{"]']],
            'media query' => ['a {} @media (max-width: 480px) { b {} c {} } d {}', ['a', 'd']],
            'media query in another' => ['@supports (color: red) { @media print { a {} } b {} } c {}', ['c']],
            'font' => ['@font-face { font-family: Raleway; } a {}', ['a']],
            'import' => ['@import url(https://example.com/css2?family=Raleway:wght@400;700); a {}', ['a']],
            'states' => ['a:hover {} a:link, a:visited, b {} a:active b {} a:focus {}', ['b']],
            'negated state' => ['a:not(:hover) {}', ['a:not(:hover)']],
            'loose semicolon' => ['a {}; b {}', ['a', 'b']],
            'without an end' => ['a {} b { color: red', ['a']],
        ];
    }
}
