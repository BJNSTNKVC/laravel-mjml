<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Converter\Values;

use Bjnstnkvc\Mjml\Converter\Values\Expression;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ExpressionTest extends TestCase
{
    /**
     * @param  list<array{int, string}>  $expected
     */
    #[Test]
    #[DataProvider('contents')]
    public function it_finds_expressions(string $contents, array $expected): void
    {
        $found = Arr::map(Expression::all($contents), fn (Expression $expression): array => [$expression->line, $expression->text]);

        $this->assertSame($expected, $found);
    }

    /**
     * Contents of files, with the lines and texts of their expressions.
     *
     * @return array<string, array{string, list<array{int, string}>}>
     */
    public static function contents(): array
    {
        return [
            'none' => ['<mj-text>John</mj-text>', []],
            'text' => ["<mj-text>\n{{ name }}</mj-text>", [[2, '{{ name }}']]],
            'attribute' => ['<mj-button href="{{ url }}">Go</mj-button>', [[1, '{{ url }}']]],
            'several on a line' => ['{{ first }} {{ last }}', [[1, '{{ first }}'], [1, '{{ last }}']]],
            'without escaping' => ["{{{ name }}}\n{!! \$name !!}", [[1, '{{{ name }}}'], [2, '{!! $name !!}']]],
            'more than once' => ["{{ name }}\n{{ name }}", [[1, '{{ name }}']]],
            'over several lines' => ["John\n{{\n  name\n}}\n{{ url }}", [[2, '{{ name }}'], [5, '{{ url }}']]],
            'in css' => ['p{color:{{ color }}}', [[1, '{{ color }}']]],
            'css' => ["@media print { p { color: red; }}\n@media print{p{color:red}}", []],
        ];
    }
}
