<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Css;

use Bjnstnkvc\Mjml\Css\Declaration;
use Bjnstnkvc\Mjml\Css\Specificity;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class DeclarationTest extends TestCase
{
    /**
     * @param  list<array{string, string}>  $expected
     */
    #[Test]
    #[DataProvider('styles')]
    public function it_reads_properties_and_values(string $css, array $expected): void
    {
        $declarations = Collection::make(Declaration::ofAttribute($css))
            ->map(fn (Declaration $declaration): array => [$declaration->name, $declaration->value])
            ->all();

        $this->assertSame($expected, $declarations);
    }

    #[Test]
    public function it_weighs_the_declarations_of_a_rule(): void
    {
        [$first, $second] = Declaration::ofRule('color: red; margin: 0 !important', Specificity::of('#one .two b'), 5);

        $this->assertSame([0, 1, 1, 1, 5, 0], $first->weight);
        $this->assertSame([2, 1, 1, 1, 5, 1], $second->weight);
    }

    #[Test]
    public function it_weighs_the_declarations_of_an_inline_style(): void
    {
        [$first, $second] = Declaration::ofAttribute('color: red; margin: 0 !important');

        $this->assertSame([1, 0, 0, 0, 0, 0], $first->weight);
        $this->assertSame([3, 0, 0, 0, 0, 1], $second->weight);
    }

    /**
     * Styles with the properties and values in them.
     *
     * @return array<string, array{string, list<array{string, string}>}>
     */
    public static function styles(): array
    {
        return [
            'nothing' => ['', []],
            'compact' => ['color:red;margin:0', [['color', 'red'], ['margin', '0']]],
            'spread out' => ["\n color : red ;\n margin : 0 auto ;\n", [['color', 'red'], ['margin', '0 auto']]],
            'important' => ['color: red !important; margin: 0! IMPORTANT', [['color', 'red'], ['margin', '0']]],
            'variable' => ['--brand: var(--red, #ff0000)', [['--brand', 'var(--red, #ff0000)']]],
            'colon and semicolon in a value' => ['background: url(data:image/png;base64,AA)', [['background', 'url(data:image/png;base64,AA)']]],
            'the same property twice' => ['width: 1px; width: 2px', [['width', '1px'], ['width', '2px']]],
            'without a value' => ['color:; margin: 0', [['margin', '0']]],
            'not a declaration' => ['color; &:hover { color: red', []],
        ];
    }
}
