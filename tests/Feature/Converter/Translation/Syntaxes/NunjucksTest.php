<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Converter\Translation\Syntaxes;

use Bjnstnkvc\Mjml\Converter\Translation\Syntaxes\Nunjucks;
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

class NunjucksTest extends TestCase
{
    use ComparesWithMjml;
    use TranslatesMjml;

    /**
     * Path of the fixture, without its extension.
     */
    private const string FIXTURE = __DIR__.'/../../../../Fixtures/Converter/order.nunjucks';

    #[Test]
    public function it_converts_an_email_that_renders_as_nunjucks_and_mjml_do(): void
    {
        /** @var array<string, mixed> $data */
        $data = File::json(self::FIXTURE.'.json');

        $translation = $this->translate(File::get(self::FIXTURE.'.mjml'), new Nunjucks);

        $this->assertSame([], $translation->unsupported());
        $this->assertSame(
            ['language', 'order', 'dark', 'vip', 'name', 'coupons', 'messages', 'email', 'previous', 'countries'],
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
        $translation = $this->translate("<mj-text>{$html}</mj-text>", new Nunjucks);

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
        $translation = $this->translate("<mj-text>{{ {$value} }}</mj-text>", new Nunjucks);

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
        $translation = $this->translate("<mj-text>{% if {$condition} %} b {% endif %}</mj-text>", new Nunjucks);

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
        $translation = $this->translate("<mj-text css-class='{$value}'>a</mj-text>", new Nunjucks);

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
        $translation = $this->translate("<mj-text>{$html}</mj-text>", new Nunjucks);

        $this->assertSame($unsupported, Arr::map($translation->unsupported(), fn (Expression $expression): string => $expression->text));
        $this->assertSame([], $translation->variables);

        $text = Blade::render(Str::between($this->line($translation), '<mj-text>', '</mj-text>'));

        foreach ($unsupported as $expression) {
            $this->assertStringContainsString($expression, $text);
        }
    }

    #[Test]
    public function it_keeps_components_around_contents_that_nunjucks_leaves_alone(): void
    {
        $translation = $this->translate('{% raw %}<mj-text>{{ a }}</mj-text>{% endraw %}', new Nunjucks);

        $this->assertStringContainsString('<mj-text>@{{ a }}</mj-text>', $this->body($translation));
        $this->assertCount(3, $translation->unsupported());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[Test]
    #[DataProvider('loops')]
    public function it_keeps_values_in_a_loop_as_nunjucks_does(string $html, array $data, string $text): void
    {
        $translation = $this->translate("<mj-section><mj-column><mj-text>{$html}</mj-text></mj-column></mj-section>", new Nunjucks);
        $email = $this->html(Writer::translation($translation), $data);

        $this->assertSame([], $translation->unsupported());
        $this->assertStringContainsString(">{$text}<", Str::squish($email));
    }

    #[Test]
    public function it_keeps_html_in_an_attribute_apart_from_the_text_around_it(): void
    {
        $translation = $this->translate("<mj-section css-class='a-{{ (b % 4)|safe }} {{ c|safe if b else d }}'></mj-section>", new Nunjucks);
        $email = $this->html(Writer::translation($translation), ['b' => 6, 'c' => 'e', 'd' => 'f']);

        $this->assertStringContainsString('class="a-2 e', $email);
    }

    #[Test]
    public function it_prints_texts_with_characters_that_blade_reads(): void
    {
        $text = "@if(a) {{ b }} <?php ?> --}} 'c'";
        $html = "{{ a|default(\"{$text}\") }}";

        $translation = $this->translate("<mj-section><mj-column><mj-text css-class='".Str::replace("'", '', $html)."'>{$html}</mj-text></mj-column></mj-section>", new Nunjucks);
        $email = $this->html(Writer::translation($translation), ['a' => null]);

        $this->assertStringContainsString('>'.e($text).'<', $email);
        $this->assertStringContainsString('class="'.e(Str::replace("'", '', $text)).'"', $email);
    }

    /**
     * @param  list<string>  $variables
     */
    #[Test]
    #[DataProvider('assignments')]
    public function it_translates_an_assignment(string $html, string $blade, array $variables = []): void
    {
        $translation = $this->translate("<mj-text>{$html}</mj-text>", new Nunjucks);

        $this->assertSame("<mj-text>{$blade}</mj-text>", $this->line($translation));
        $this->assertSame($variables, $translation->variables);
        $this->assertSame([], $translation->unsupported());
    }

    /**
     * HTML, with its translation and the variables it needs.
     *
     * @return array<string, array{0: string, 1: string, 2?: list<string>}>
     */
    public static function texts(): array
    {
        return [
            'html' => ['{{ a|safe }} {{ a|safe|trim }}', '{!! $a !!} {!! Str::of($a)->trim() !!}', ['a']],
            'escaped value' => ['{{ a|e }} {{ a|escape|safe }} {{ a|forceescape }}', '{{ $a }} {{ $a }} {{ $a }}', ['a']],
            'line breaks as html' => ['{{ a|e|nl2br }} {{ a|nl2br }}', '{!! nl2br(e($a)) !!} {{ nl2br($a) }}', ['a']],
            'html with a value to fall back on' => ["{{ a|safe|default('b') }}", '{!! $a !!}', ['a']],
            'choice with html' => ['{{ a|safe if b else c }}', '{!! (Value::isSomething($b ?? null) ? $a : e($c)) !!}', ['b', 'a', 'c']],
            'html as part of a text' => ['{{ a ~ (b|safe) }} {{ a|safe|upper }}', '{{ $a . $b }} {{ Str::of($a)->upper() }}', ['a', 'b']],
            'text' => ['{{ "a" }} {{ 5 }}', 'a 5'],
            'text with html' => ["{{ '<b>' }} {{ '<b>'|safe }}", "{{ chr(60).'b'.chr(62) }} <b>"],
            'braces as text' => ["{{ '{{' }} name {{ '}}' }}", '@{{ name }}'],
            'nothing' => ['a{{ none }}{{ null }}b', 'a{{ null }}{{ null }}b'],
            'comparison' => ['{{ a == b }} {{ true }}', "{{ Value::alike(\$a, \$b) ? 'true' : 'false' }} {{ true ? 'true' : 'false' }}", ['a', 'b']],
            'comments' => ['a{# b #}{#- {{ c }} -#}', 'a{{-- b --}}{{-- {{ c }} --}}'],
            'contents nunjucks leaves alone' => [
                'a {%- raw -%} {{ b }} {% if %} {%- endraw %} c {% verbatim %}{{ d }}{% endverbatim %}',
                'a@{{ b }} {% if %} c @{{ d }}',
            ],
            'spaces it takes away' => ["a \n{{- b -}}\u{A0} c", 'a{{ $b }}c', ['b']],
            'condition with other parts' => [
                '{% if a %} b {% elif c %} d {% elseif e %} f {% else %} g {% endif %}',
                '@if(Value::isSomething($a ?? null)) b @elseif(Value::isSomething($c ?? null)) d @elseif(Value::isSomething($e ?? null)) f @else g @endif',
                ['a', 'c', 'e'],
            ],
            'condition that waits' => ['{% ifAsync a %} b {% endif %}', '@if(Value::isSomething($a ?? null)) b @endif', ['a']],
            'loop' => [
                '{% for product in products %} {{ product.name }} {{ name }} {% endfor %}',
                "@foreach(\$products ?? [] as \$product) {{ data_get(\$product, 'name') }} {{ \$name }} @endforeach",
                ['products', 'name'],
            ],
            'loop that waits' => [
                '{% asyncEach a in b %} {{ a }} {% endeach %} {%- asyncAll a in b %} {{ a }} {% endall %}',
                "@foreach(\$b ?? [] as \$a) {{ \$a }} @endforeach{{ '' }}@foreach(\$b ?? [] as \$a) {{ \$a }} @endforeach",
                ['b'],
            ],
            'loop with another part' => [
                '{% for a in b.c %} {{ a }} {% else %} {{ d }} {% endfor %}',
                "@forelse(data_get(\$b ?? null, 'c') ?? [] as \$a) {{ \$a }} @empty {{ \$d }} @endforelse",
                ['b', 'd'],
            ],
            'loop with keys' => [
                '{% for a, b in c %} {{ a }} {{ b }} {% endfor %}',
                '@foreach($c ?? [] as $a => $b) {{ $a }} {{ $b }} @endforeach',
                ['c'],
            ],
            'loop through numbers' => [
                '{% for a in range(3) %} {{ a }} {% endfor %} {% for a in range(b, 9, 2) %} {{ a }} {% endfor %}',
                '@foreach(Value::range(3) as $a) {{ $a }} @endforeach @foreach(Value::range($b ?? null, 9, 2) as $a) {{ $a }} @endforeach',
                ['b'],
            ],
            'loop through values in the file' => ["{% for a in ['b', 2] %} {{ a }} {% endfor %}", "@foreach(['b', 2] as \$a) {{ \$a }} @endforeach"],
            'loop through dictionaries in the file' => [
                "{% for a in [{b: 'c'}, {'b': d}] %} {{ a.b }} {% endfor %}",
                "@foreach([['b' => 'c'], ['b' => \$d ?? null]] as \$a) {{ data_get(\$a, 'b') }} @endforeach",
                ['d'],
            ],
            'loop with a choice' => [
                '{% for a in b if c %} {{ a }} {% endfor %}',
                '@foreach((Value::isSomething($c ?? null) ? ($b ?? null) : null) ?? [] as $a) {{ $a }} @endforeach',
                ['c', 'b'],
            ],
            'loop with its position' => [
                '{% for a in b %} {{ loop.index }} {{ loop.index0 }} {{ loop.revindex }} {{ loop.revindex0 }} {{ loop.length }} {% if loop.first or not loop.last %} c {% endif %} {% endfor %}',
                '@foreach($b ?? [] as $a) {{ $loop->iteration }} {{ $loop->index }} {{ $loop->remaining + 1 }} {{ $loop->remaining }} {{ $loop->count }} @if($loop->first || ! $loop->last) c @endif @endforeach',
                ['b'],
            ],
            'loop through groups' => [
                "{% for a, b in c|groupby('d') %} {{ a }} {{ b|length }} {% endfor %}",
                "@foreach(Value::items(\$c ?? null)->groupBy('d') as \$a => \$b) {{ \$a }} {{ Value::count(\$b) }} @endforeach",
                ['c'],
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
            'list' => ["{% set a = ['b', 'c'] %}{{ a[0] }}", "@php(\$a = ['b', 'c']){{ data_get(\$a, '0') }}"],
            'comparison' => ["{% set a = b == 'c' %}{% if a %} d {% endif %}", "@php(\$a = Value::alike(\$b, 'c'))@if(\$a) d @endif", ['b']],
            'every part of a condition' => [
                '{% if a %} {% set b = 1 %} {% else %} {% set b = 2 %} {% endif %} {{ b }}',
                '@if(Value::isSomething($a ?? null)) @php($b = 1) @else @php($b = 2) @endif {{ $b }}',
                ['a'],
            ],
            'some parts of a condition' => [
                '{% if a %} {% set b = 1 %} {% endif %} {{ b }}',
                '@if(Value::isSomething($a ?? null)) @php($b = 1) @endif {{ $b ?? null }}',
                ['a', 'b'],
            ],
            'loop with a value from outside of it' => [
                '{% set a = 0 %} {% for b in c %} {% set a = a + b %} {{ a }} {% endfor %} {{ a }}',
                '@php($a = 0) @foreach($c ?? [] as $b) @php($a = Value::add($a, $b)) {{ $a }} @endforeach {{ $a }}',
                ['c'],
            ],
            'loop with a value of its own' => [
                '{% for a in b %} {% set c = a.d %} {{ c }} {% endfor %} {{ c }}',
                "@foreach(\$b ?? [] as \$a) @php(\$c2 = data_get(\$a, 'd')) {{ \$c2 }} @endforeach {{ \$c }}",
                ['b', 'c'],
            ],
            'loop with a value of the item before' => [
                '{% for a in b %} {{ c }} {% set c = a %} {% endfor %} {{ c }}',
                '@php($c2 = $c ?? null)@foreach($b ?? [] as $a) {{ $c2 }} @php($c2 = $a) @endforeach {{ $c }}',
                ['c', 'b'],
            ],
            'loop inside another' => [
                '{% for a in b %} {% set c = 0 %} {% for d in a %} {% set c = c + d %} {% endfor %} {{ c }} {% endfor %}',
                '@foreach($b ?? [] as $a) @php($c = 0) @foreach($a ?? [] as $d) @php($c = Value::add($c, $d)) @endforeach {{ $c }} @endforeach',
                ['b'],
            ],
            'some parts of a condition in a loop' => [
                '{% for a in b %} {% if a %} {% set c = 1 %} {% endif %} {{ c }} {% endfor %} {{ c }}',
                '@php($c2 = $c ?? null)@foreach($b ?? [] as $a) @if(Value::isSomething($a)) @php($c2 = 1) @endif {{ $c2 }} @endforeach {{ $c }}',
                ['c', 'b'],
            ],
            'part of a loop for an empty list' => [
                '{% for a in b %} {% else %} {% set c = 2 %} {{ c }} {% endfor %} {{ c }}',
                '@forelse($b ?? [] as $a) @empty @php($c2 = 2) {{ $c2 }} @endforelse {{ $c }}',
                ['b', 'c'],
            ],
            'list after a loop' => [
                '{% set a = [1, 2] %} {% for b in a %} {{ b }} {% endfor %} {{ a[0] }}',
                "@php(\$a = [1, 2]) @foreach(\$a ?? [] as \$b) {{ \$b }} @endforeach {{ data_get(\$a, '0') }}",
            ],
            'item of a loop' => [
                '{% for a in b %} {% set a = a|upper %} {{ a }} {% endfor %} {{ a }}',
                '@foreach($b ?? [] as $a2) @php($a2 = Str::of($a2)->upper()) {{ $a2 }} @endforeach {{ $a }}',
                ['b', 'a'],
            ],
            'item with the name of an assignment' => [
                '{% set a = 1 %} {% for a in b %} {{ a }} {% endfor %} {{ a }}',
                '@php($a = 1) @foreach($b ?? [] as $a2) {{ $a2 }} @endforeach {{ $a }}',
                ['b'],
            ],
        ];
    }

    /**
     * Loops, with their data and the text they print.
     *
     * @return array<string, array{string, array<string, mixed>, string}>
     */
    public static function loops(): array
    {
        return [
            'value from outside of the loop' => [
                '{% set total = 1 %}{% for size in sizes %}{% set total = total + size %}{% endfor %}{{ total }}',
                ['sizes' => [9, 2]],
                '12',
            ],
            'value of the item before' => [
                '{% for size in sizes %}{% if last %}{{ last }}, {% endif %}{% set last = size %}{% endfor %}{{ last }}.',
                ['sizes' => [9, 2, 4], 'last' => null],
                '9, 2, .',
            ],
            'loop inside another' => [
                '{% for sizes in rows %}{% for size in sizes %}{{ last }}-{% set last = size %}{% endfor %};{% endfor %}',
                ['rows' => [[1, 2], [3, 4]], 'last' => null],
                '-1-;-3-;',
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
            'length' => ['a.length', 'Value::length($a)'],
            'length of a value in a path' => ['a.b.length + 1', "Value::length(data_get(\$a, 'b')) + 1"],
            'length of a list in the file' => ['[1, a].length', 'Value::length([1, $a])'],
            'value to fall back on' => ["a|default('b')", "\$a ?? 'b'"],
            'value to fall back on in a path' => ["a.b|d('c')", "data_get(\$a ?? null, 'b') ?? 'c'"],
            'value to fall back on without one' => ['a|default', "\$a ?? ''"],
            'value to fall back on when false' => ["a|default('b', true)", "Value::isSomething(\$a ?? null) ? \$a : 'b'"],
            'choice' => ["'b' if a else 'c'", "Value::isSomething(\$a ?? null) ? 'b' : 'c'"],
            'choice without another value' => ['a if b', 'Value::isSomething($b ?? null) ? $a : null', ['b', 'a']],
            'text without another one' => ["'b' if a", "Value::isSomething(\$a ?? null) ? 'b' : ''"],
            'choice between brackets' => [
                "'a' if a else ('b' if b else 'c')",
                "Value::isSomething(\$a ?? null) ? 'a' : (Value::isSomething(\$b ?? null) ? 'b' : 'c')",
                ['a', 'b'],
            ],
            'first of several values' => [
                "a or b or 'c'",
                "Value::isSomething(\$a ?? null) ? \$a : (Value::isSomething(\$b ?? null) ? \$b : 'c')",
                ['a', 'b'],
            ],
            'last of several values' => ['a and b', 'Value::isSomething($a ?? null) ? $b : $a', ['a', 'b']],
            'joined values' => ["a ~ ' (' ~ b.c ~ ')'", "\$a . ' (' . data_get(\$b, 'c') . ')'", ['a', 'b']],
            'text and a value' => ["'b' + a", "'b' . \$a"],
            'values to add up or join' => ['a + b', 'Value::add($a, $b)', ['a', 'b']],
            'sum' => ['a + 1 - b * 2', '$a + 1 - $b * 2', ['a', 'b']],
            'sum between brackets' => ['(a + 1) * -b / 2 % 3', '($a + 1) * -$b / 2 % 3', ['a', 'b']],
            'number joined after a sum' => ['a ~ 1 + 2', '$a . 1 . 2'],
            'power' => ['a ** 2 ** 3', 'pow(pow($a, 2), 3)'],
            'division without decimals' => ['a // 2 * 3', 'intval(floor($a / 2)) * 3'],
            'texts' => ['a|upper|trim ~ a|lower', 'Str::of($a)->upper()->trim() . Str::of($a)->lower()'],
            'capitals' => ['a|capitalize ~ a|title', "Str::of(\$a)->lower()->ucfirst() . Value::title(\$a, '')"],
            'replacement' => ["a|replace('b', 'c')", "Str::of(\$a)->replace('b', 'c')"],
            'shorter text' => ["a|truncate(9) ~ a|truncate(9, true, '')", "Str::of(\$a)->limit(9, '...', true) . Str::of(\$a)->limit(9, '')"],
            'shorter text without a length' => ['a|truncate', "Str::of(\$a)->limit(255, '...', true)"],
            'text without tags' => ['a|striptags', 'Str::of($a)->stripTags()->squish()'],
            'address' => ['a|urlencode', "Str::of(\$a)->pipe('rawurlencode')"],
            'items' => ['a|first ~ a|last', 'Value::items($a)->first() . Value::items($a)->last()'],
            'joined items' => ["a|join(', ') ~ a|join", "Value::items(\$a)->implode(', ') . Value::items(\$a)->implode('')"],
            'joined items by a key' => ["a|join(', ', 'b')", "Value::items(\$a)->pluck('b')->implode(', ')"],
            'sum of items' => ["a|sum + a|sum('b')", "Value::items(\$a)->sum() + Value::items(\$a)->sum('b')"],
            'items in another order' => ['a|reverse|join', "Value::items(Value::items(\$a)->reverse()->values())->implode('')"],
            'items in rows' => ['a|batch(2)|length', 'Value::count(array_chunk(Value::items($a)->all(), 2))'],
            'items by their keys' => ['a|dictsort|first', "Value::items(Value::items(\$a)->sortKeysUsing('strcasecmp'))->first()"],
            'items with a value' => [
                "a|selectattr('b')|length + a|rejectattr('b')|length",
                "Value::count(Value::items(\$a ?? null)->filter(fn (\$item): bool => Value::isSomething(data_get(\$item, 'b')))->values()) + Value::count(Value::items(\$a ?? null)->filter(fn (\$item): bool => Value::isNothing(data_get(\$item, 'b')))->values())",
            ],
            'numbers' => [
                "a|abs + a|int + a|float + a|round + a|round(2) + a|round(0, 'ceil') + a|round(0, 'floor')",
                'abs($a) + intval($a) + floatval($a) + round($a) + round($a, 2) + ceil($a) + floor($a)',
            ],
            'methods for texts' => ['a.toUpperCase() ~ a.toLowerCase().trim()', 'Str::of($a)->upper() . Str::of($a)->lower()->trim()'],
            'method for numbers' => ['a.toFixed(2) ~ (a * 2).toFixed()', "number_format(\$a, 2, '.', '') . number_format(\$a * 2, 0, '.', '')"],
            'methods for lists' => ["a.join() ~ a.join(' ')", "Value::items(\$a)->implode(',') . Value::items(\$a)->implode(' ')"],
            'parts of a text' => ["a.split(' ')[0]", "data_get(explode(' ', \$a), '0')"],
            'part of a value' => ['a.slice(1) ~ a.slice(-2) ~ a.slice(1, 4)', 'Value::slice($a, 1) . Value::slice($a, -2) . Value::slice($a, 1, 3)'],
            'characters blade reads' => ["a|default('@if(b) {{ \\'\"<')", "\$a ?? (chr(64).'if(b) '.chr(123).chr(123).' '.chr(39).chr(34).chr(60))"],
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
            'value' => ['a.b', "Value::isSomething(data_get(\$a ?? null, 'b'))"],
            'opposite' => ['not a', 'Value::isNothing($a ?? null)'],
            'opposite of an opposite' => ['not not a', '! Value::isNothing($a ?? null)'],
            'several values' => [
                '(a or b) and not (c and d)',
                '(Value::isSomething($a ?? null) || Value::isSomething($b ?? null)) && ! (Value::isSomething($c ?? null) && Value::isSomething($d ?? null))',
                ['a', 'b', 'c', 'd'],
            ],
            'choice' => ['a if b else true', '(Value::isSomething($b ?? null) ? Value::isSomething($a ?? null) : true)', ['b', 'a']],
            'alike' => ["a == 'b'", "Value::alike(\$a ?? null, 'b')"],
            'not alike' => ['a != 2', '! Value::alike($a ?? null, 2)'],
            'same value' => ["a === 'b'", "Value::identical(\$a ?? null, 'b')"],
            'other value' => ['a !== none', '! Value::identical($a ?? null, null)'],
            'size' => ['a.b >= 100', "data_get(\$a ?? null, 'b') >= 100"],
            'length' => ['a.length > 0', 'Value::length($a ?? null) > 0'],
            'value in a list' => ["a in ['b', 'c']", "Value::contains(['b', 'c'], \$a ?? null)"],
            'value not in a list' => ["'b' not in a", "! Value::contains(\$a ?? null, 'b')"],
            'opposite of a value in a list' => ['not a in b', '! Value::contains($b ?? null, $a ?? null)', ['b', 'a']],
            'defined' => ['a is defined', '($a ?? null) !== null'],
            'not defined' => ['a.b is not defined', "data_get(\$a ?? null, 'b') === null"],
            'undefined' => ['a is undefined', '($a ?? null) === null'],
            'none' => ['a is not none', '($a ?? null) !== null'],
            'null' => ['a is null', '($a ?? null) === null'],
            'odd' => ['a is odd', '($a ?? null) % 2 !== 0'],
            'even' => ['not a|length is even', '! (Value::count($a ?? null) % 2 === 0)'],
            'divisible' => ['a is divisibleby(3)', '($a ?? null) % 3 === 0'],
            'text' => ['a is string', 'is_string($a ?? null)'],
            'true or false as a test' => ['a is truthy or a is falsy', 'Value::isSomething($a ?? null) || Value::isNothing($a ?? null)'],
            'tests that compare' => [
                'a is eq(1) or a is ne(2) or a is equalto(3) or a is sameas(4)',
                'Value::identical($a ?? null, 1) || ! Value::identical($a ?? null, 2) || Value::identical($a ?? null, 3) || Value::identical($a ?? null, 4)',
            ],
            'tests for the size' => [
                'a is gt(1) and a is ge(2) and a is lt(9) and a is le(8)',
                '($a ?? null) > 1 && ($a ?? null) >= 2 && ($a ?? null) < 9 && ($a ?? null) <= 8',
            ],
            'tests turned around' => [
                'a is not even and a is not divisibleby(2) and a is not eq(1) and a is not gt(9) and a is not string',
                '($a ?? null) % 2 !== 0 && ($a ?? null) % 2 !== 0 && ! Value::identical($a ?? null, 1) && ! (($a ?? null) > 9) && ! is_string($a ?? null)',
            ],
            'methods' => [
                "a.includes('b') or a.startsWith('b') or a.endsWith('b')",
                "Value::contains(\$a ?? null, 'b') || Str::startsWith(\$a ?? null, 'b') || Str::endsWith(\$a ?? null, 'b')",
            ],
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
            'condition' => ['{% if a == "b" %}c{% endif %}', "{{ Value::alike(\$a ?? null, 'b') ? 'c' : '' }}", ['a']],
            'condition with a choice' => [
                '{% if a %}b {{ c or d }}{% endif %}',
                "{!! (Value::isSomething(\$a ?? null) ? 'b '.e(Value::isSomething(\$c ?? null) ? \$c : \$d) : '') !!}",
                ['a', 'c', 'd'],
            ],
            'comment' => ['a{# b #}c', 'ac', []],
        ];
    }

    /**
     * HTML that Nunjucks reads and the converter does not support.
     *
     * @return array<string, array{0: string, 1?: list<string>}>
     */
    public static function unsupported(): array
    {
        $block = fn (string $start, string $end): array => ["{% {$start} %}b{% {$end} %}", ["{% {$start} %}", "{% {$end} %}"]];

        return [
            'filter' => ['{{ a|sort }}'],
            'filter with too much' => ['{{ a|upper(1) }}'],
            'filter with a named option' => ['{{ a|truncate(length=9) }}'],
            'filter with an option that varies' => ["{{ a|default('b', c) }}"],
            'filter with a way to round that varies' => ['{{ a|round(0, b) }}'],
            'shorter text by an option that varies' => ['{{ a|truncate(9, b) }}'],
            'filter for numbers on a text' => ["{{ 'a'|int }}"],
            'items in rows without a size' => ['{{ a|batch|length }}'],
            'items in rows that are filled up' => ["{{ a|batch(2, 'b')|length }}"],
            'groups without a key' => ['{{ a|groupby|length }}'],
            'items with a key a view cannot have' => ["{{ a|selectattr('*')|length }}"],
            'dictionary by its values' => ["{{ a|dictsort(false, 'value')|length }}"],
            'html as an option' => ['{{ a|default(b|safe) }}'],
            'html in a list' => ['{{ [a|safe]|join }}'],
            'html in a condition' => ['{{ a|safe or b }}'],
            'html of a list' => ['{{ [1]|safe }}'],
            'html with an option' => ['{{ a|safe(1) }}'],
            'test' => $block('if a is mapping', 'endif'),
            'test with a value' => $block('if a is escaped(1)', 'endif'),
            'test with several values' => $block('if a is eq(1, 2)', 'endif'),
            'opposite of a comparison' => $block('if not a == b', 'endif'),
            'opposite of a sum' => $block('if not a + 1', 'endif'),
            'two comparisons' => $block('if 1 < a < 3', 'endif'),
            'function' => ['{{ a(1) }}'],
            'cycler' => ["{% set a = cycler('b', 'c') %}"],
            'range without an end' => ['{% for a in range() %}b{% endfor %}', ['{% for a in range() %}', '{% endfor %}']],
            'method' => ['{{ a.b() }}'],
            'method with too much' => ['{{ a.trim(1) }}'],
            'decimals of a text' => ["{{ 'a'.toFixed(2) }}"],
            'start of a text that varies' => $block('if a.startsWith(b)', 'endif'),
            'search without a value' => $block('if a.includes()', 'endif'),
            'parts of a text by nothing' => ["{{ a.split('')[0] }}"],
            'part with an end that varies' => ['{{ a.slice(0, b) }}'],
            'part with an end from the last' => ['{{ a.slice(0, -1) }}'],
            'part with an end as a text' => ["{{ a.slice(0, '1') }}"],
            'regular expression' => ["{{ a|replace(r/b/g, 'c') }}"],
            'part of a list' => ['{{ a[1:2] }}'],
            'path from a text' => ["{{ 'a'.b }}"],
            'key a view cannot have' => ["{{ a['*'] }}"],
            'list' => ["{{ ['a'] }}"],
            'dictionary' => ['{{ {a: 1} }}'],
            'dictionary with a number as key' => ["{{ {1: 'a'}|length }}"],
            'choice with a list' => ['{{ a or [1] }}'],
            'several choices without brackets' => ["{{ 'a' if a else 'b' if b else 'c' }}"],
            'empty expression' => ['{{ }}'],
            'sum with a list' => ['{{ [1] + [2] }}'],
            'text with a list' => ["{{ 'a' + ['b'] }}"],
            'remainder next to a division without decimals' => ['{{ a // 2 % 2 }} {{ a % 9 // 2 }}', ['{{ a // 2 % 2 }}', '{{ a % 9 // 2 }}']],
            'number below zero from a text' => ["{{ -'a' }}"],
            'power of a text' => ["{{ 'a' ** 2 }}"],
            'word that is no name' => ['{{ a + in }}'],
            'sign that is no operator' => ['{{ a ? b }}'],
            'name laravel uses' => ['{{ message }}'],
            'position outside of a loop' => ['{{ loop.index }}'],
            'loop as a value' => ['{% for a in [1] %}{{ loop }}{% endfor %}', ['{{ loop }}']],
            'values in turns' => ["{% for a in [1] %}{{ loop.cycle('b', 'c') }}{% endfor %}", ["{{ loop.cycle('b', 'c') }}"]],
            'loop with two names for a list in the file' => $block('for a, b in [[1, 2]]', 'endfor'),
            'loop with three names' => $block('for a, b, c in d', 'endfor'),
            'assignment of several values' => ['{% set a, b = 1 %}'],
            'assignment of html' => ['{% set a = b|safe %}'],
            'assignment to a name laravel uses' => ['{% set message = 1 %}'],
            'variable with contents' => $block('set a', 'endset'),
            'choice between cases' => ['{% switch a %}{% case 1 %}b{% default %}c{% endswitch %}', ['{% switch a %}', '{% case 1 %}', '{% default %}', '{% endswitch %}']],
            'macro' => $block('macro a(b)', 'endmacro'),
            'call' => $block('call a()', 'endcall'),
            'filter for contents' => $block('filter upper', 'endfilter'),
            'block' => $block('block a', 'endblock'),
            'other file' => ["{% include 'a.html' %}"],
            'import' => ["{% import 'a.html' as a %}"],
            'tag of your own' => ['{% a %}'],
            'quote without an end' => ["{{ a' }}"],
        ];
    }
}
