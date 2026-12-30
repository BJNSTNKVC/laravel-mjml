<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Converter\Translation\Syntaxes;

use Bjnstnkvc\Mjml\Converter\Translation\Syntaxes\Jinja;
use Bjnstnkvc\Mjml\Converter\Values\Expression;
use Bjnstnkvc\Mjml\Converter\Writing\Writer;
use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\Concerns\TranslatesMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class JinjaTest extends TestCase
{
    use ComparesWithMjml;
    use TranslatesMjml;

    /**
     * Path of the fixture, without its extension.
     */
    private const string FIXTURE = __DIR__.'/../../../../Fixtures/Converter/order.jinja';

    #[Test]
    public function it_converts_an_email_that_renders_as_jinja_and_mjml_do(): void
    {
        /** @var array<string, mixed> $data */
        $data = File::json(self::FIXTURE.'.json');

        $translation = $this->translate(File::get(self::FIXTURE.'.mjml'), new Jinja);

        $this->assertSame([], $translation->unsupported());
        $this->assertSame(
            ['language', 'order', 'dark', 'vip', 'name', 'coupons', 'messages', 'email', 'countries'],
            $translation->variables,
        );
        $this->assertSameMarkup(File::get(self::FIXTURE.'.html'), $this->html(Writer::translation($translation), $data));
    }

    /**
     * @param  list<string>  $variables
     */
    #[Test]
    #[DataProvider('texts')]
    public function it_translates_html(string $html, string $blade, array $variables = []): void
    {
        $translation = $this->translate("<mj-text>{$html}</mj-text>", new Jinja);

        $this->assertSame("<mj-text>{$blade}</mj-text>", $this->line($translation));
        $this->assertSame($variables, $translation->variables);
        $this->assertSame([], $translation->unsupported());
    }

    /**
     * @param  list<string>  $variables
     */
    #[Test]
    #[DataProvider('values')]
    public function it_translates_a_value(string $value, string $php, array $variables = ['a']): void
    {
        $translation = $this->translate("<mj-text>{{ {$value} }}</mj-text>", new Jinja);

        $this->assertSame("<mj-text>{{ {$php} }}</mj-text>", $this->line($translation));
        $this->assertSame($variables, $translation->variables);
    }

    /**
     * @param  list<string>  $variables
     */
    #[Test]
    #[DataProvider('conditions')]
    public function it_translates_a_condition(string $condition, string $php, array $variables = ['a']): void
    {
        $translation = $this->translate("<mj-text>{% if {$condition} %} b {% endif %}</mj-text>", new Jinja);

        $this->assertSame("<mj-text>@if({$php}) b @endif</mj-text>", $this->line($translation));
        $this->assertSame($variables, $translation->variables);
    }

    /**
     * @param  list<string>  $variables
     */
    #[Test]
    #[DataProvider('attributes')]
    public function it_translates_an_attribute_of_a_component(string $value, string $blade, array $variables): void
    {
        $translation = $this->translate("<mj-text css-class='{$value}'>a</mj-text>", new Jinja);

        $this->assertSame("<mj-text css-class=\"{$blade}\">a</mj-text>", $this->line($translation));
        $this->assertSame($variables, $translation->variables);
        $this->assertSame([], $translation->unsupported());
    }

    /**
     * @param  list<string>|null  $unsupported
     */
    #[Test]
    #[DataProvider('unsupported')]
    public function it_keeps_what_it_does_not_support_as_text(string $html, ?array $unsupported = null): void
    {
        $unsupported ??= [$html];
        $translation = $this->translate("<mj-text>{$html}</mj-text>", new Jinja);

        $this->assertSame($unsupported, Arr::map($translation->unsupported(), fn (Expression $expression): string => $expression->text));
        $this->assertSame([], $translation->variables);

        $text = Blade::render(Str::between($this->line($translation), '<mj-text>', '</mj-text>'));

        foreach ($unsupported as $expression) {
            $this->assertStringContainsString($expression, $text);
        }
    }

    #[Test]
    public function it_keeps_components_around_contents_that_jinja_leaves_alone(): void
    {
        $translation = $this->translate('{% raw %}<mj-text>{{ a }}</mj-text>{% endraw %}', new Jinja);

        $this->assertStringContainsString('<mj-text>@{{ a }}</mj-text>', $this->body($translation));
        $this->assertCount(3, $translation->unsupported());
    }

    #[Test]
    public function it_goes_through_a_dictionary_as_jinja_does(): void
    {
        $loop = '{% for name in prices if prices[name] > 1 %}{{ name|title }}: {{ prices[name] }}. {% endfor %}';

        $translation = $this->translate("<mj-section><mj-column><mj-text>{$loop}</mj-text></mj-column></mj-section>", new Jinja);
        $email = $this->html(Writer::translation($translation), ['prices' => ['tea' => 1, 'iced coffee' => 3, 'juice' => 2]]);

        $this->assertStringContainsString('>Iced Coffee: 3. Juice: 2.<', $email);
    }

    #[Test]
    public function it_prints_texts_with_characters_that_blade_reads(): void
    {
        $text = "@if(a) {{ b }} <?php ?> --}} 'c'";
        $html = "{{ a|default(\"{$text}\") }}";

        $translation = $this->translate("<mj-section><mj-column><mj-text css-class='".Str::replace("'", '', $html)."'>{$html}</mj-text></mj-column></mj-section>", new Jinja);
        $email = $this->html(Writer::translation($translation), ['a' => null]);

        $this->assertStringContainsString('>'.e($text).'<', $email);
        $this->assertStringContainsString('class="'.e(Str::replace("'", '', $text)).'"', $email);
    }

    #[Test]
    public function it_imports_the_classes_that_an_email_calls(): void
    {
        $blade = fn (string $html): string => Writer::translation($this->translate("<mj-text>{$html}</mj-text>", new Jinja));

        $this->assertStringStartsWith('<mjml>', $blade('{{ a }}'));
        $this->assertStringStartsWith("@use('Illuminate\Support\Str')\n<mjml>", $blade('{{ a|upper }}'));
        $this->assertStringStartsWith(
            "@use('Bjnstnkvc\Mjml\Helpers\Value')\n@use('Illuminate\Support\Str')\n<mjml>",
            $blade('{{ a|upper if a else b }}'),
        );
    }

    /**
     * @param  list<string>  $variables
     */
    #[Test]
    #[DataProvider('assignments')]
    public function it_translates_an_assignment(string $html, string $blade, array $variables = []): void
    {
        $translation = $this->translate("<mj-text>{$html}</mj-text>", new Jinja);

        $this->assertSame("<mj-text>{$blade}</mj-text>", $this->line($translation));
        $this->assertSame($variables, $translation->variables);
        $this->assertSame([], $translation->unsupported());
    }

    #[Test]
    public function it_assigns_values_outside_of_components(): void
    {
        $translation = $this->translate(<<<'MJML'
            {% set color = 'red' %}
            <mjml><mj-body>
                {% set width = 100 %}
                <mj-raw> {% set a = color %} {% set b = a %} </mj-raw>
                <mj-raw><p>{% set c = b %}</p></mj-raw>
                <mj-section css-class="{{ c }}"><mj-column width="{{ width }}px" /></mj-section>
            </mj-body></mjml>
            MJML, new Jinja);

        $this->assertStringStartsWith("@php(\$color = 'red')\n<mjml>", Writer::translation($translation));
        $this->assertSame([], $translation->variables);
        $this->assertSame(<<<'BLADE'
            @php($width = 100)
            @php($a = $color)
            @php($b = $a)
            <mj-raw><p>@php($c = $b)</p></mj-raw>
            <mj-section css-class="{{ $c }}">
                <mj-column width="{{ $width }}px" />
            </mj-section>
            BLADE, $this->body($translation));
    }

    #[Test]
    public function it_keeps_an_assignment_apart_from_texts_that_end_php(): void
    {
        $translation = $this->translate(<<<'MJML'
            {% set color = 'red' %}
            <mj-section><mj-column>
                <mj-text>{{ color }}</mj-text>
                <mj-raw>@endphp <mj-text></mj-text></mj-raw>
            </mj-column></mj-section>
            MJML, new Jinja);

        $email = $this->html(Writer::translation($translation));

        $this->assertStringContainsString('>red<', $email);
        $this->assertStringContainsString('@endphp <mj-text></mj-text>', $email);
    }

    #[Test]
    public function it_starts_over_for_each_item_as_jinja_does(): void
    {
        $loop = <<<'HTML'
            {% set total = 1 %}{% set color = 'black' %}
            {% for size in sizes %}
                {% set total = total + size %}
                {% if size > 5 %}{% set color = 'red' %}{% endif %}
                {{ total }} {{ color }}
            {% endfor %}
            {{ total }} {{ color }}
            HTML;

        $translation = $this->translate("<mj-section><mj-column><mj-text>{$loop}</mj-text></mj-column></mj-section>", new Jinja);
        $email = $this->html(Writer::translation($translation), ['sizes' => [9, 2]]);

        $this->assertStringContainsString('10 red 3 black 1 black', Str::squish($email));
    }

    /**
     * HTML, with its translation and the variables it needs.
     *
     * @return array<string, array{0: string, 1: string, 2?: list<string>}>
     */
    public static function texts(): array
    {
        return [
            'html' => ['{{ a|safe }} {{ a|upper|safe }}', '{!! $a !!} {!! Str::of($a)->upper() !!}', ['a']],
            'escaped value' => ['{{ a|e }} {{ a|escape }}', '{{ $a }} {{ $a }}', ['a']],
            'text' => ['{{ "a" }} {{ 5 }}', 'a 5'],
            'text with html' => ["{{ '<b>' }}", "{{ chr(60).'b'.chr(62) }}"],
            'braces as text' => ["{{ '{{' }} name {{ '}}' }}", '@{{ name }}'],
            'comments' => ['a{# b #}{#- {{ c }} -#}', 'a{{-- b --}}{{-- {{ c }} --}}'],
            'comment that ends one of blade' => ['{# a --}} #}', '{{-- a -- }} --}}'],
            'contents jinja leaves alone' => [
                'a {%- raw -%} {{ b }} {% if %} {%- endraw %} c',
                'a@{{ b }} {% if %} c',
            ],
            'spaces it takes away' => ["a \n{{- b -}}\u{A0} c", 'a{{ $b }}c', ['b']],
            'signs that keep spaces' => ['a {%+ if b +%} c {%+ endif %}', 'a @if(Value::isTruthy($b ?? null)) c @endif', ['b']],
            'condition with other parts' => [
                '{% if a %} b {% elif c %} d {% else %} e {% endif %}',
                '@if(Value::isTruthy($a ?? null)) b @elseif(Value::isTruthy($c ?? null)) d @else e @endif',
                ['a', 'c'],
            ],
            'loop' => [
                '{% for product in products %} {{ product.name }} {{ name }} {% endfor %}',
                "@foreach(\$products ?? [] as \$product) {{ data_get(\$product, 'name') }} {{ \$name }} @endforeach",
                ['products', 'name'],
            ],
            'loop with another part' => [
                '{% for a in b.c %} {{ a }} {% else %} {{ a }} {% endfor %}',
                "@forelse(data_get(\$b ?? null, 'c') ?? [] as \$a2) {{ \$a2 }} @empty {{ \$a }} @endforelse",
                ['b', 'a'],
            ],
            'loop with keys' => [
                '{% for a, b in c.items() %} {{ a }} {{ b }} {% endfor %} {% for a, b in c|items %} {{ a }} {% endfor %}',
                '@foreach($c ?? [] as $a => $b) {{ $a }} {{ $b }} @endforeach @foreach($c ?? [] as $a => $b) {{ $a }} @endforeach',
                ['c'],
            ],
            'loop with a condition' => [
                '{% for a in b if a.c and d %} {{ a }} {% endfor %}',
                "@foreach(Value::items(\$b ?? null)->filter(fn (\$a): bool => Value::isTruthy(data_get(\$a, 'c')) && Value::isTruthy(\$d ?? null)) as \$a) {{ \$a }} @endforeach",
                ['b', 'd'],
            ],
            'loop with a condition for its keys' => [
                '{% for a, b in c.items() if a != "d" %} {{ b }} {% endfor %}',
                "@foreach(Value::items(\$c ?? null)->filter(fn (\$b, \$a): bool => ! Value::equals(\$a, 'd')) as \$a => \$b) {{ \$b }} @endforeach",
                ['c'],
            ],
            'loop through the keys of a dictionary' => [
                '{% for a in b.c %} {{ a }}: {{ b.c[a].d }} {% endfor %}',
                "@foreach(Value::items(data_get(\$b ?? null, 'c'))->keys() as \$a) {{ \$a }}: {{ data_get(data_get(data_get(\$b ?? null, 'c'), [\$a]), 'd') }} @endforeach",
                ['b'],
            ],
            'loop through keys with a condition' => [
                '{% for a in b if b[a] %} {{ a }} {% endfor %}',
                '@foreach(Value::items($b ?? null)->keys()->filter(fn ($a): bool => Value::isTruthy(data_get($b ?? null, [$a]))) as $a) {{ $a }} @endforeach',
                ['b'],
            ],
            'loop that looks something else up' => [
                '{% for a in b %} {{ c[a] }} {% endfor %} {{ b[a] }}',
                '@foreach($b ?? [] as $a2) {{ data_get($c ?? null, [$a2]) }} @endforeach {{ data_get($b ?? null, [$a ?? null]) }}',
                ['b', 'c', 'a'],
            ],
            'loop through values in the file' => [
                "{% for a in ['b', 2] %} {{ a }} {% endfor %}",
                "@foreach(['b', 2] as \$a) {{ \$a }} @endforeach",
            ],
            'loop with something to fall back on' => [
                '{% for a in b|default([]) %} {{ a }} {% endfor %} {% for a in b or c %} {{ a }} {% endfor %}',
                '@foreach($b ?? [] as $a) {{ $a }} @endforeach @foreach((Value::isTruthy($b ?? null) ? ($b ?? null) : ($c ?? null)) ?? [] as $a) {{ $a }} @endforeach',
                ['b', 'c'],
            ],
            'loop with its position' => [
                '{% for a in b %} {{ loop.index }} {{ loop.index0 }} {{ loop.revindex }} {{ loop.revindex0 }} {{ loop.length }} {% if loop.first or not loop.last %} c {% endif %} {% endfor %}',
                '@foreach($b ?? [] as $a) {{ $loop->iteration }} {{ $loop->index }} {{ $loop->remaining + 1 }} {{ $loop->remaining }} {{ $loop->count }} @if($loop->first || ! $loop->last) c @endif @endforeach',
                ['b'],
            ],
            'loop with values in turns' => [
                "{% for a in b %} {{ loop.cycle('odd', 'even') }} {% endfor %}",
                "@foreach(\$b ?? [] as \$a) {{ ['odd', 'even'][\$loop->index % 2] }} @endforeach",
                ['b'],
            ],
        ];
    }

    /**
     * Assignments, with their translation and the variables they need.
     *
     * @return array<string, array{0: string, 1: string, 2?: list<string>}>
     */
    public static function assignments(): array
    {
        return [
            'value' => ['{% set a = b * 2 %}{{ a }}', '@php($a = $b * 2){{ $a }}', ['b']],
            'value of the variable itself' => ["{% set a = a|default('b') %}{{ a }}", "@php(\$a = \$a ?? 'b'){{ \$a }}", ['a']],
            'variable used before' => ['{{ a }}{% set a = 1 %}{{ a }}', '{{ $a }}@php($a = 1){{ $a }}', ['a']],
            'list' => ["{% set a = ['b', 'c'] %}{{ a[0] }}", "@php(\$a = ['b', 'c']){{ data_get(\$a, '0') }}"],
            'text as a key' => ['{% set a = b|lower %}{{ c[a] }}', '@php($a = Str::of($b)->lower()){{ data_get($c ?? null, [(string) $a]) }}', ['b', 'c']],
            'every part of a condition' => [
                '{% if a %} {% set b = 1 %} {% else %} {% set b = 2 %} {% endif %} {{ b }}',
                '@if(Value::isTruthy($a ?? null)) @php($b = 1) @else @php($b = 2) @endif {{ $b }}',
                ['a'],
            ],
            'some parts of a condition' => [
                '{% if a %} {% set b = 1 %} {% elif b %} {% set c = 1 %} {% endif %} {{ b }}',
                '@if(Value::isTruthy($a ?? null)) @php($b = 1) @elseif(Value::isTruthy($b ?? null)) @php($c = 1) @endif {{ $b ?? null }}',
                ['a', 'b'],
            ],
            'condition after an assignment' => [
                "{% set a = 'b' %} {% if c %} {% set a = 'd' %} {% endif %} {{ a }}",
                "@php(\$a = 'b') @if(Value::isTruthy(\$c ?? null)) @php(\$a = 'd') @endif {{ \$a }}",
                ['c'],
            ],
            'loop' => [
                '{% for a in b %} {% set c = a.d %} {{ c }} {% set c = c + 1 %} {{ c }} {% endfor %}',
                "@foreach(\$b ?? [] as \$a) @php(\$c = data_get(\$a, 'd')) {{ \$c }} @php(\$c = \$c + 1) {{ \$c }} @endforeach",
                ['b'],
            ],
            'loop with a value from outside of it' => [
                '{% set a = 0 %} {% for b in c %} {% set a = a + b %} {{ a }} {% endfor %} {{ a }}',
                '@php($a = 0) @foreach($c ?? [] as $b) @php($a2 = $a + $b) {{ $a2 }} @endforeach {{ $a }}',
                ['c'],
            ],
            'loop with a numbered name in the file' => [
                '{% set a = 0 %} {% for b in c %} {% set a2 = 1 %} {% set a = 2 %} {{ a }} {% endfor %}',
                '@php($a = 0) @foreach($c ?? [] as $b) @php($a2 = 1) @php($a3 = 2) {{ $a3 }} @endforeach',
                ['c'],
            ],
            'item of a loop' => [
                '{% for a in b %} {% set a = a|upper %} {{ a }} {% endfor %}',
                '@foreach($b ?? [] as $a) @php($a = Str::of($a)->upper()) {{ $a }} @endforeach',
                ['b'],
            ],
            'some parts of a condition in a loop' => [
                '{% for a in b %} {% if a %} {% set c = 1 %} {% endif %} {{ c }} {% endfor %}',
                '@foreach($b ?? [] as $a) @php($c2 = $c ?? null)@if(Value::isTruthy($a)) @php($c2 = 1) @endif {{ $c2 }} @endforeach',
                ['b', 'c'],
            ],
            'every part of a condition in a loop' => [
                '{% for a in b %} {% if a %} {% set c = 1 %} {% else %} {% set c = 2 %} {% endif %} {{ c }} {% endfor %}',
                '@foreach($b ?? [] as $a) @if(Value::isTruthy($a)) @php($c = 1) @else @php($c = 2) @endif {{ $c }} @endforeach',
                ['b'],
            ],
            'part of a loop for an empty list' => [
                '{% set a = 1 %} {% for b in c %} {% else %} {% set a = 2 %} {{ a }} {% endfor %} {{ a }}',
                '@php($a = 1) @forelse($c ?? [] as $b) @empty @php($a2 = 2) {{ $a2 }} @endforelse {{ $a }}',
                ['c'],
            ],
            'item with the name of an assignment' => [
                '{% set a = 1 %} {% for a in b %} {{ a }} {% endfor %} {{ a }}',
                '@php($a = 1) @foreach($b ?? [] as $a2) {{ $a2 }} @endforeach {{ $a }}',
                ['b'],
            ],
        ];
    }

    /**
     * Values, with their PHP and the variables they need.
     *
     * @return array<string, array{0: string, 1: string, 2?: list<string>}>
     */
    public static function values(): array
    {
        return [
            'path' => ['a.b.0', "data_get(\$a, 'b.0')"],
            'path with brackets' => ["a['b c'][0].d", "data_get(\$a, 'b c.0.d')"],
            'path with a key from a variable' => ['a[b.c].d', "data_get(data_get(\$a ?? null, [data_get(\$b ?? null, 'c')]), 'd')", ['a', 'b']],
            'value to fall back on' => ["a|default('b')", "\$a ?? 'b'"],
            'value to fall back on in a path' => ["a.b|d('c')", "data_get(\$a ?? null, 'b') ?? 'c'"],
            'value to fall back on without one' => ['a|default', "\$a ?? ''"],
            'value to fall back on when false' => ["a|default('b', true)", "Value::isTruthy(\$a ?? null) ? \$a : 'b'"],
            'value to fall back on by name' => ["a|default(default_value='b', boolean=false)", "\$a ?? 'b'"],
            'choice' => ["'b' if a else 'c'", "Value::isTruthy(\$a ?? null) ? 'b' : 'c'"],
            'choice without another value' => ['a if b', 'Value::isTruthy($b ?? null) ? $a : null', ['b', 'a']],
            'choice between several values' => [
                "'a' if a else 'b' if b else 'c'",
                "Value::isTruthy(\$a ?? null) ? 'a' : (Value::isTruthy(\$b ?? null) ? 'b' : 'c')",
                ['a', 'b'],
            ],
            'first of several values' => ["a or b or 'c'", "Value::isTruthy(\$a ?? null) ? \$a : (Value::isTruthy(\$b ?? null) ? \$b : 'c')", ['a', 'b']],
            'last of several values' => ['a and b', 'Value::isTruthy($a ?? null) ? $b : $a', ['a', 'b']],
            'joined values' => ["a ~ ' (' ~ b.c ~ ')'", "\$a . ' (' . data_get(\$b, 'c') . ')'", ['a', 'b']],
            'text and a value' => ["'b' + a", "'b' . \$a"],
            'sum' => ['a + 1 - b * 2', '$a + 1 - $b * 2', ['a', 'b']],
            'sum between brackets' => ['(a + 1) * -b / 2 % 3', 'Value::remainder(($a + 1) * -$b / 2, 3)', ['a', 'b']],
            'number below zero' => ['-(a - 1) - -5 + -(-a)', '-($a - 1) - -5 + -(-$a)'],
            'number with decimals' => ['a * 1.21', '$a * 1.21'],
            'texts' => ['a|upper|trim ~ a|lower', 'Str::of($a)->upper()->trim() . Str::of($a)->lower()'],
            'capitals' => ['a|capitalize ~ a|title', 'Str::of($a)->lower()->ucfirst() . Value::title($a)'],
            'capitals of a text without spaces' => ['a|trim|title|trim', 'Str::of(Value::title(Str::of($a)->trim()))->trim()'],
            'replacement' => ["a|replace('b', 'c')", "Str::of(\$a)->replace('b', 'c')"],
            'address' => ['a|urlencode', "Str::of(\$a)->pipe('rawurlencode')->replace('%2F', '/')"],
            'length' => ['a|length + a|count', 'Value::count($a) + Value::count($a)'],
            'items' => ['a|first ~ a|last', 'Value::items($a)->first() . Value::items($a)->last()'],
            'joined items' => ["a|join(', ') ~ a|join", "Value::items(\$a)->implode(', ') . Value::items(\$a)->implode('')"],
            'joined items by a key' => ["a|join(', ', attribute='b')", "Value::items(\$a)->pluck('b')->implode(', ')"],
            'sum of items' => ["a|sum + a|sum('b')", "Value::items(\$a)->sum() + Value::items(\$a)->sum('b')"],
            'numbers' => ['a|abs + a|int + a|round + a|round(2)', 'abs($a) + intval($a) + Value::round($a) + Value::round($a, 2)'],
            'format' => ['"%s: %05d, %.2f%%"|format(a, a, a)', "sprintf('%s: %05d, %.2F%%', \$a, \$a, \$a)"],
            'format as an operator' => ["'$%.2f' % a", "sprintf('$%.2F', \$a)"],
            'characters blade reads' => ["a|default('@if(b) {{ \\'\"<')", "\$a ?? (chr(64).'if(b) '.chr(123).chr(123).' '.chr(39).chr(34).chr(60))"],
            'signs a text writes with a backslash' => ["a|default('b\\n\\\\c')", "\$a ?? ('b'.chr(10).chr(92).'c')"],
        ];
    }

    /**
     * Conditions, with their PHP and the variables they need.
     *
     * @return array<string, array{0: string, 1: string, 2?: list<string>}>
     */
    public static function conditions(): array
    {
        return [
            'value' => ['a.b', "Value::isTruthy(data_get(\$a ?? null, 'b'))"],
            'opposite' => ['not a', 'Value::isFalsy($a ?? null)'],
            'several values' => [
                '(a or b) and not (c and d)',
                '(Value::isTruthy($a ?? null) || Value::isTruthy($b ?? null)) && ! (Value::isTruthy($c ?? null) && Value::isTruthy($d ?? null))',
                ['a', 'b', 'c', 'd'],
            ],
            'values without brackets' => [
                'a or b and c',
                'Value::isTruthy($a ?? null) || (Value::isTruthy($b ?? null) && Value::isTruthy($c ?? null))',
                ['a', 'b', 'c'],
            ],
            'choice' => [
                'a if b else true',
                '(Value::isTruthy($b ?? null) ? Value::isTruthy($a ?? null) : true)',
                ['b', 'a'],
            ],
            'same value' => ["a == 'b'", "Value::equals(\$a ?? null, 'b')"],
            'other value' => ['a != 2', '! Value::equals($a ?? null, 2)'],
            'word for a value' => ['a == True and a != None and a != false', 'Value::equals($a ?? null, true) && ! Value::equals($a ?? null, null) && ! Value::equals($a ?? null, false)'],
            'size' => ['a.b >= 100', "data_get(\$a ?? null, 'b') >= 100"],
            'size of a variable' => ['a < b + 1', '($a ?? null) < ($b ?? null) + 1', ['a', 'b']],
            'value in a list' => ["a in ['b', 'c',]", "Value::contains(['b', 'c'], \$a ?? null)"],
            'value not in a list' => ["'b' not in a", "! Value::contains(\$a ?? null, 'b')"],
            'defined' => ['a is defined', '($a ?? null) !== null'],
            'not defined' => ['a.b is not defined', "data_get(\$a ?? null, 'b') === null"],
            'undefined' => ['a is undefined', '($a ?? null) === null'],
            'none' => ['a is not none', '($a ?? null) !== null'],
            'odd' => ['a is odd', '($a ?? null) % 2 !== 0'],
            'even' => ['a|length is even', 'Value::count($a ?? null) % 2 === 0'],
            'divisible' => ['a is divisibleby 3', '($a ?? null) % 3 === 0'],
            'not divisible' => ['a is not divisibleby(3)', '($a ?? null) % 3 !== 0'],
            'filter' => ["a|lower == 'b'", "Value::equals(Str::of(\$a ?? null)->lower(), 'b')"],
        ];
    }

    /**
     * Attributes, with their translation and the variables they need.
     *
     * @return array<string, array{string, string, list<string>}>
     */
    public static function attributes(): array
    {
        return [
            'value' => ['a {{ b }}', 'a {{ $b }}', ['b']],
            'html' => ['{{ a|safe }}', '{!! $a !!}', ['a']],
            'condition' => ['{% if a == "b" %}c{% endif %}', "{{ Value::equals(\$a ?? null, 'b') ? 'c' : '' }}", ['a']],
            'condition with a choice' => [
                '{% if a %}b {{ c or d }}{% endif %}',
                "{!! (Value::isTruthy(\$a ?? null) ? 'b '.e(Value::isTruthy(\$c ?? null) ? \$c : \$d) : '') !!}",
                ['a', 'c', 'd'],
            ],
            'condition with a value to fall back on' => [
                '{% if a %}{{ b }}{% else %}{{ c or "d" }}{% endif %}',
                "{{ Value::isTruthy(\$a ?? null) ? \$b : (Value::isTruthy(\$c ?? null) ? \$c : 'd') }}",
                ['a', 'b', 'c'],
            ],
            'comment' => ['a{# b #}c', 'ac', []],
        ];
    }

    /**
     * HTML that Jinja reads and the converter does not support.
     *
     * @return array<string, array{0: string, 1?: list<string>}>
     */
    public static function unsupported(): array
    {
        $block = fn (string $start, string $end): array => ["{% {$start} %}b{% {$end} %}", ["{% {$start} %}", "{% {$end} %}"]];

        return [
            'filter' => ['{{ a|truncate(9) }}'],
            'filter with too much' => ['{{ a|upper(1) }}'],
            'filter with an unknown option' => ["{{ a|join(', ', b='c') }}"],
            'filter with an option that varies' => ["{{ a|default('b', c) }}"],
            'filter for numbers on a text' => ["{{ 'a'|int }}"],
            'replacement of nothing' => ["{{ a|replace('', 'b') }}"],
            'replacement with a limit' => ["{{ a|replace('b', 'c', 1) }}"],
            'html as part of a value' => ['{{ a|safe|upper }}'],
            'html as part of a text' => ['{{ a ~ b|safe }}'],
            'escaped html' => ['{{ a|e|safe }}'],
            'format from a variable' => ['{{ a|format(b) }}'],
            'format without its values' => ["{{ '%s %s'|format(a) }}"],
            'format php reads differently' => ["{{ '%e'|format(a) }}"],
            'format of a number with a text' => ["{{ '%d'|format('a') }}"],
            'format of true or false' => ["{{ '%s'|format(true) }}"],
            'test' => ['{% if a is string %}b{% endif %}', ['{% if a is string %}', '{% endif %}']],
            'function' => ['{{ a(1) }}'],
            'method' => ['{{ a.b() }}'],
            'keys and items outside of a loop' => ['{{ a.items() }}'],
            'part of a list' => ['{{ a[1:2] }}'],
            'item from the end' => ['{{ a[-1] }}'],
            'path from a text' => ["{{ 'a'.b }}"],
            'key a view cannot have' => ["{{ a['*'] }}"],
            'list' => ["{{ ['a'] }}"],
            'dictionary' => ["{{ {'a': 1}['a'] }}"],
            'true or false' => ['{{ a == b }}'],
            'choice with true or false' => ['{{ a or false }}'],
            'nothing' => ['{{ none }}'],
            'empty expression' => ['{{ }}'],
            'sum with a list' => ['{{ [1] + [2] }}'],
            'text with a list' => ["{{ 'a' + ['b'] }}"],
            'power' => ['{{ a ** 2 }}'],
            'division without decimals' => ['{{ a // 2 }}'],
            'two comparisons' => ['{% if 1 < a < 3 %}b{% endif %}', ['{% if 1 < a < 3 %}', '{% endif %}']],
            'number php reads differently' => ['{{ a + 010 }}'],
            'number with an exponent' => ['{{ a * 1e3 }}'],
            'text with the number of a letter' => ["{{ a ~ '\\x41' }}"],
            'word that is no name' => ['{{ a + in }}'],
            'sign that is no operator' => ['{{ a ? b }}'],
            'name laravel uses' => ['{{ message }}'],
            'position outside of a loop' => ['{{ loop.index }}'],
            'values in turns outside of a loop' => ["{{ loop.cycle('a') }}"],
            'loop as a value' => ['{% for a in [1] %}{{ loop }}{% endfor %}', ['{{ loop }}']],
            'neighbours in a loop' => ['{% for a in [1] %}{{ loop.previtem }}{% endfor %}', ['{{ loop.previtem }}']],
            'loop that calls itself' => $block('for a in b recursive', 'endfor'),
            'loop with a condition on its position' => $block('for a in b if loop.first', 'endfor'),
            'loop with several names' => $block('for a, b in c', 'endfor'),
            'loop with three names' => $block('for a, b, c in d', 'endfor'),
            'assignment of several values' => ['{% set a, b = 1, 2 %}'],
            'assignment to a key' => ['{% set a.b = 1 %}'],
            'assignment to a name laravel uses' => ['{% set message = 1 %}'],
            'assignment in a block that is not supported' => [
                '{% if a is string %}{% set b = 1 %}{% endif %}',
                ['{% if a is string %}', '{% set b = 1 %}', '{% endif %}'],
            ],
            'variable with contents' => $block('set a', 'endset'),
            'macro' => $block('macro a(b)', 'endmacro'),
            'call' => $block('call a()', 'endcall'),
            'names' => $block('with a = 1', 'endwith'),
            'filter for contents' => $block('filter upper', 'endfilter'),
            'block' => $block('block a', 'endblock'),
            'translation' => $block('trans', 'endtrans'),
            'names in a block' => ['{% block a %}{{ b }}{% endblock %}', ['{% block a %}', '{{ b }}', '{% endblock %}']],
            'other file' => ["{% include 'a.html' %}"],
            'tag of your own' => ['{% a %}'],
            'other part with a value' => ['{% if true %}{% else a %}{% endif %}', ['{% if true %}', '{% else a %}', '{% endif %}']],
            'condition for the other part of a loop' => [
                '{% for a in [1] %}{% elif b %}{% endfor %}',
                ['{% for a in [1] %}', '{% elif b %}', '{% endfor %}'],
            ],
            'quote without an end' => ["{{ a' }}"],
            'three braces' => ['{{{ a }}}'],
        ];
    }
}
