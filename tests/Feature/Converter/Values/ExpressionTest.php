<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Converter\Values;

use Bjnstnkvc\Mjml\Converter\Values\Expression;
use Bjnstnkvc\Mjml\Exceptions\InvalidMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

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

    #[Test]
    public function it_finds_the_directives_of_the_app(): void
    {
        $this->assertSame([], Expression::all('@money($total)'));

        Blade::directive('money', fn (string $value): string => "<?php echo {$value}; ?>");

        $this->assertSame(['@money($total)'], Arr::pluck(Expression::all('@money($total)'), 'text'));
    }

    #[Test]
    public function it_rejects_contents_it_cannot_read(): void
    {
        $limit = (string) ini_set('pcre.backtrack_limit', '1');

        $this->expectException(InvalidMjml::class);

        try {
            Expression::all('{{ name }}');
        } finally {
            ini_set('pcre.backtrack_limit', $limit);
        }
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
            'braces inside' => ["{{ 'hi' | trans({ a: { b: name } }) }}", [[1, "{{ 'hi' | trans({ a: { b: name } }) }}"]]],
            'four braces' => ['{{{{raw}}}} {{{{/raw}}}}', [[1, '{{{{raw}}}}'], [1, '{{{{/raw}}}}']]],
            'never closed' => ['{{ first {{ last }} {% if vip <% if (vip)', [[1, '{{ last }}']]],
            'tags' => ["{% if vip %}\n{%- for item in items -%}\n{% endif %}", [[1, '{% if vip %}'], [2, '{%- for item in items -%}'], [3, '{% endif %}']]],
            'tag over several lines' => ["{% set\n  name = 'John'\n%}", [[1, "{% set name = 'John' %}"]]],
            'tag in an attribute' => ['<mj-section css-class="{% if vip %}vip{% endif %}">', [[1, '{% if vip %}'], [1, '{% endif %}']]],
            'comment' => ['{# Shown to {{ name }} #}', [[1, '{# Shown to {{ name }} #}']]],
            'scripts' => ["<% if (vip && total > 1) { %>\n<%= name %>", [[1, '<% if (vip && total > 1) { %>'], [2, '<%= name %>']]],
            'php' => ["<?php if (\$total > 1): ?>\n<?= \$name ?>", [[1, '<?php if ($total > 1): ?>'], [2, '<?= $name ?>']]],
            'xml' => ['<?xml version="1.0" ?>', []],
            'directives' => ["@if (count(\$items) > 1)\n@else\n@endif", [[1, '@if (count($items) > 1)'], [2, '@else'], [3, '@endif']]],
            'words like directives' => ['john@if.com @if @section @endless @@if(true) john@env(1) {"@context": "https://schema.org"}', []],
            'in css' => ['p{color:{{ color }}}', [[1, '{{ color }}']]],
            'css' => ["@media print { p { color: red; }}\n@media print{p{color:red}}", []],
            'css with ids' => ['@media (width:50%){#a{width:50%}#b{color:#ffffff}}@import url(a.css);@supports (gap:0){#c{gap:0}}', []],
        ];
    }
}
