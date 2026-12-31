<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Converter\Translation\Syntaxes;

use Bjnstnkvc\Mjml\Converter\Translation\Syntaxes\Twig;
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
use Twig\Environment;
use Twig\Loader\ArrayLoader;

class TwigTest extends TestCase
{
    use ComparesWithMjml;
    use TranslatesMjml;

    /**
     * Path of the fixture, without its extension.
     */
    private const string FIXTURE = __DIR__.'/../../../../Fixtures/Converter/order.twig';

    #[Test]
    public function it_converts_an_email_that_renders_as_twig_and_mjml_do(): void
    {
        /** @var array<string, mixed> $data */
        $data = File::json(self::FIXTURE.'.json');

        $translation = $this->translate(File::get(self::FIXTURE.'.mjml'), new Twig);

        $this->assertSame([], $translation->unsupported());
        $this->assertSame(
            ['language', 'order', 'dark', 'vip', 'name', 'coupons', 'messages', 'email', 'countries'],
            $translation->variables,
        );
        $this->assertSameMarkup(File::get(self::FIXTURE.'.html'), $this->html(Writer::translation($translation), $data));
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_prints_what_twig_prints(string $html): void
    {
        $data = [
            'name' => 'john <b>doe</b>',
            'zero' => '0',
            'empty' => '',
            'nothing' => null,
            'number' => 1234.5,
            'date' => '2026-03-04 05:06:07',
            'words' => ['Lorem', 'ipsum', 'dolor'],
            'prices' => ['tea' => 3, 'iced coffee' => 12, 'juice' => 7],
            'users' => [['name' => 'Jane', 'age' => 30], ['name' => 'John', 'age' => 25]],
            'none' => [],
        ];

        $translation = $this->translate("<mj-section><mj-column><mj-text>{$html}</mj-text></mj-column></mj-section>", new Twig);
        $email = $this->html(Writer::translation($translation), $data);
        $text = Str::betweenFirst($email, 'color:#000000;">', '</div>');
        $expected = (new Environment(new ArrayLoader))->createTemplate($html)->render($data);

        $this->assertSame([], $translation->unsupported());
        $this->assertSame(Str::squish($expected), Str::squish($text));
    }

    /**
     * @param  list<string>  $variables
     */
    #[Test]
    #[DataProvider('texts')]
    public function it_translates_html(string $html, string $blade, array $variables = []): void
    {
        $translation = $this->translate("<mj-text>{$html}</mj-text>", new Twig);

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
        $translation = $this->translate("<mj-text>{{ {$value} }}</mj-text>", new Twig);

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
        $translation = $this->translate("<mj-text>{% if {$condition} %} b {% endif %}</mj-text>", new Twig);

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
        $translation = $this->translate("<mj-text css-class='{$value}'>a</mj-text>", new Twig);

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
        $translation = $this->translate("<mj-text>{$html}</mj-text>", new Twig);

        $this->assertSame($unsupported, Arr::map($translation->unsupported(), fn (Expression $expression): string => $expression->text));
        $this->assertSame([], $translation->variables);

        $text = Blade::render(Str::between($this->line($translation), '<mj-text>', '</mj-text>'));

        foreach ($unsupported as $expression) {
            $this->assertStringContainsString($expression, $text);
        }
    }

    #[Test]
    public function it_keeps_components_around_contents_that_twig_leaves_alone(): void
    {
        $translation = $this->translate('{% verbatim %}<mj-text>{{ a }}</mj-text>{% endverbatim %}', new Twig);

        $this->assertStringContainsString('<mj-text>@{{ a }}</mj-text>', $this->body($translation));
        $this->assertCount(3, $translation->unsupported());
    }

    #[Test]
    public function it_prints_texts_with_characters_that_blade_reads(): void
    {
        $text = "@if(a) {{ b }} <?php ?> --}} 'c'";
        $html = "{{ a|default(\"{$text}\") }}";

        $translation = $this->translate("<mj-section><mj-column><mj-text css-class='".Str::replace("'", '', $html)."'>{$html}</mj-text></mj-column></mj-section>", new Twig);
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
        $translation = $this->translate("<mj-text>{$html}</mj-text>", new Twig);

        $this->assertSame("<mj-text>{$blade}</mj-text>", $this->line($translation));
        $this->assertSame($variables, $translation->variables);
        $this->assertSame([], $translation->unsupported());
    }

    /**
     * Templates to render with Twig as well.
     *
     * @return array<string, array{string}>
     */
    public static function templates(): array
    {
        return [
            'text and html' => ["{{ name }} {{ name|raw }} {{ '<i>a</i>' }} {{ zero ? '<i>a</i>' : name }}"],
            'values that count as false' => ['{% if zero %}a{% endif %}{% if empty %}b{% endif %}{% if none %}c{% endif %}{% if words %}d{% endif %}'],
            'true and false' => ['{{ number > 5 }}-{{ number < 5 }}-{{ zero == 0 }}-{{ not nothing }}'],
            'values to fall back on' => ["{{ zero|default('a') }} {{ empty|default('b') }} {{ empty ?? 'c' }}{{ nothing ?? 'd' }} {{ zero ?: 'e' }}"],
            'order of operators' => ["{{ 1 + 2 * 3 }} {{ 2 ** 3 ** 2 }} {{ -2 ** 2 }} {{ (-2) ** 2 }} {{ 7 // 2 }} {{ -7 // 2 }} {{ 7 % 4 }} {{ 'a' ~ (1 + 2) ~ 'b' }} {{ not zero == 1 }}"],
            'filters for texts' => ["{{ name|upper }} {{ name|title }} {{ 'éLAN vital'|capitalize }} {{ name|striptags }} {{ ' a '|trim }} {{ 'a b/c'|url_encode }} {{ name|replace({'john': 'Jane'}) }}"],
            'filters for numbers' => ["{{ number|round }} {{ number|round(0, 'floor') }} {{ number|number_format(2, ',', '.') }} {{ -3|abs }} {{ '%05.1f'|format(number) }}"],
            'filters for lists' => ["{{ words|join(', ', ' and ') }} {{ words|first }} {{ words|last }} {{ words|length }} {{ words|slice(1, 2)|join }} {{ words|reverse|join(' ') }} {{ prices|keys|join(' ') }} {{ name[0:4] }}"],
            'functions for lists' => ["{{ users|sort((a, b) => a.age <=> b.age)|column('name')|join(' ') }} {{ users|filter(user => user.age > 25)|map(user => user.name|upper)|join }} {{ prices|reduce((total, price) => total + price, 0) }} {{ (users|find(user => user.age == 25)).name }}"],
            'dates' => ["{{ date|date }} {{ date|date('d.m.Y') }} {{ date|date_modify('+1 month')|date('F') }} {{ 0|date('Y', 'UTC') }}"],
            'tests' => ['{% if words is iterable and none is empty and zero is not empty and 4 is even and 9 is divisible by(3) %}a{% endif %}'],
            'comparisons' => ["{% if 'Lorem' in words and 'ohn' in name and 3 not in 4..6 and name starts with 'john' and name matches '/doe/' %}a{% endif %}"],
            'loop' => ["{% for name, price in prices %}{{ loop.index }}/{{ loop.length }} {{ name }}: {{ price }}{{ loop.last ? '.' : ', ' }}{% endfor %} {{ name }}"],
            'loop that adds up' => ['{% set total = 0 %}{% for price in prices %}{% set total = total + price %}{% endfor %}{{ total }}'],
            'loop without items' => ['{% for word in none %}a{% else %}b{% endfor %}'],
            'loop in a loop' => ["{% for user in users %}{% for word in words %}{{ loop.parent.loop.index }}{{ loop.index }}{{ cycle(['a', 'b'], loop.index0) }} {% endfor %}{% endfor %}"],
        ];
    }

    /**
     * HTML, with its translation and the variables it needs.
     *
     * @return array<string, array{0: string, 1: string, 2?: list<string>}>
     */
    public static function texts(): array
    {
        return [
            'html' => ['{{ a|raw }} {{ a|upper|raw }}', '{!! $a !!} {!! Str::upper($a) !!}', ['a']],
            'escaped value' => ["{{ a|e }} {{ a|escape('html') }}", '{{ $a }} {{ $a }}', ['a']],
            'text' => ['{{ "a" }} {{ 5 }}', 'a 5'],
            'text with html' => ["{{ '<b>' }}", '<b>'],
            'text with html to choose' => ["{{ a ? '<b>' : b }}", "{!! ((\$a ?? null) ? chr(60).'b'.chr(62) : e(\$b)) !!}", ['a', 'b']],
            'text with html to fall back on' => ["{{ a ?? '<br>' }}", "{!! ((\$a ?? null) !== null ? e(\$a) : chr(60).'br'.chr(62)) !!}", ['a']],
            'line breaks' => ['{{ a|nl2br }} {{ a|raw|nl2br }}', '{!! nl2br(e($a)) !!} {!! nl2br($a) !!}', ['a']],
            'braces as text' => ["{{ '{{' }} name {{ '}}' }}", '@{{ name }}'],
            'comments' => ['a{# b #}{#- {{ c }} -#}', 'a{{-- b --}}{{-- {{ c }} --}}'],
            'contents twig leaves alone' => ['a {%- verbatim -%} {{ b }} {% if %} {%- endverbatim %} c', 'a@{{ b }} {% if %} c'],
            'spaces it takes away' => ["a \n{{- b -}} \n c", 'a{{ $b }}c', ['b']],
            'spaces it takes away on a line' => ['a {{~ b ~}} c', 'a{{ $b }}c', ['b']],
            'condition with other parts' => [
                '{% if a %} b {% elseif c %} d {% else %} e {% endif %}',
                '@if($a ?? null) b @elseif($c ?? null) d @else e @endif',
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
                '{% for a, b in c %} {{ a }} {{ b }} {% endfor %}',
                '@foreach($c ?? [] as $a => $b) {{ $a }} {{ $b }} @endforeach',
                ['c'],
            ],
            'loop through items that pass a condition' => [
                '{% for a in b|filter(a => a.c and d) %} {{ a }} {% endfor %}',
                "@foreach(Value::items(\$b ?? null)->filter(fn (\$a) => data_get(\$a, 'c') && (\$d ?? null)) as \$a) {{ \$a }} @endforeach",
                ['b', 'd'],
            ],
            'loop through items with a key that passes' => [
                "{% for a, b in c|filter((b, a) => a != 'd') %} {{ b }} {% endfor %}",
                "@foreach(Value::items(\$c ?? null)->filter(fn (\$b, \$a) => \$a != 'd') as \$a => \$b) {{ \$b }} @endforeach",
                ['c'],
            ],
            'loop through numbers' => [
                '{% for a in 1..b %} {{ a }} {% endfor %}',
                '@foreach(range(1, $b ?? null) as $a) {{ $a }} @endforeach',
                ['b'],
            ],
            'loop through values in the file' => ["{% for a in ['b', 2] %} {{ a }} {% endfor %}", "@foreach(['b', 2] as \$a) {{ \$a }} @endforeach"],
            'loop through values with keys in the file' => [
                "{% for a, b in {c: 1, 'd e': 2, (f): 3, 4: g, g} %} {{ b }} {% endfor %}",
                "@foreach(['c' => 1, 'd e' => 2, \$f ?? null => 3, 4 => \$g ?? null, 'g' => \$g ?? null] as \$a => \$b) {{ \$b }} @endforeach",
                ['f', 'g'],
            ],
            'loop with something to fall back on' => [
                '{% for a in b|default([]) %} {{ a }} {% endfor %} {% for a in b ?: c %} {{ a }} {% endfor %}',
                '@foreach($b ?? [] as $a) {{ $a }} @endforeach @foreach((($b ?? null) ? ($b ?? null) : ($c ?? null)) ?? [] as $a) {{ $a }} @endforeach',
                ['b', 'c'],
            ],
            'loop through items in rows' => [
                '{% for a in b|batch(2) %} {% for c in a %} {{ c }} {% endfor %} {% endfor %}',
                '@foreach(array_chunk(Value::items($b ?? null)->all(), 2, true) as $a) @foreach($a ?? [] as $c) {{ $c }} @endforeach @endforeach',
                ['b'],
            ],
            'loop with its position' => [
                '{% for a in b %} {{ loop.index }} {{ loop.index0 }} {{ loop.revindex }} {{ loop.revindex0 }} {{ loop.length }} {% if loop.first or not loop.last %} c {% endif %} {% endfor %}',
                '@foreach($b ?? [] as $a) {{ $loop->iteration }} {{ $loop->index }} {{ $loop->remaining + 1 }} {{ $loop->remaining }} {{ $loop->count }} @if($loop->first || ! $loop->last) c @endif @endforeach',
                ['b'],
            ],
            'loop with the position of the one around it' => [
                '{% for a in b %} {% for c in a %} {{ loop.parent.loop.index }} {% endfor %} {% endfor %}',
                '@foreach($b ?? [] as $a) @foreach($a ?? [] as $c) {{ $loop->parent->iteration }} @endforeach @endforeach',
                ['b'],
            ],
            'loop with values in turns' => [
                "{% for a in b %} {{ cycle(['odd', 'even'], loop.index0) }} {% endfor %}",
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
            'value of the variable itself' => [
                "{% set a = a|default('b') %}{{ a }}",
                "@php(\$a = Value::isPresent(\$a ?? null) ? \$a : 'b'){{ \$a }}",
                ['a'],
            ],
            'list' => ["{% set a = ['b', 'c'] %}{{ a[0] }}", "@php(\$a = ['b', 'c']){{ data_get(\$a, '0') }}"],
            'true or false' => ["{% set a = b == 'c' %}{% if a %} d {% endif %}{{ a }}", "@php(\$a = \$b == 'c')@if(\$a) d @endif{{ \$a }}", ['b']],
            'every part of a condition' => [
                '{% if a %} {% set b = 1 %} {% else %} {% set b = 2 %} {% endif %} {{ b }}',
                '@if($a ?? null) @php($b = 1) @else @php($b = 2) @endif {{ $b }}',
                ['a'],
            ],
            'some parts of a condition' => [
                '{% if a %} {% set b = 1 %} {% endif %} {{ b }}',
                '@if($a ?? null) @php($b = 1) @endif {{ $b ?? null }}',
                ['a', 'b'],
            ],
            'loop' => [
                '{% for a in b %} {% set c = a.d %} {{ c }} {% endfor %}',
                "@foreach(\$b ?? [] as \$a) @php(\$c = data_get(\$a, 'd')) {{ \$c }} @endforeach",
                ['b'],
            ],
            'loop with a value from outside of it' => [
                '{% set a = 0 %} {% for b in c %} {% set a = a + b %} {{ a }} {% endfor %} {{ a }}',
                '@php($a = 0) @foreach($c ?? [] as $b) @php($a = $a + $b) {{ $a }} @endforeach {{ $a }}',
                ['c'],
            ],
            'loop with a value that it only sometimes sets' => [
                '{% for a in b %} {% if a %} {% set c = 1 %} {% endif %} {{ c }} {% endfor %} {{ c }}',
                '@foreach($b ?? [] as $a) @if($a) @php($c = 1) @endif {{ $c ?? null }} @endforeach {{ $c ?? null }}',
                ['b', 'c'],
            ],
            'loop in a loop' => [
                '{% set a = 0 %} {% for b in c %} {% for d in b %} {% set a = a + d %} {% endfor %} {% endfor %} {{ a }}',
                '@php($a = 0) @foreach($c ?? [] as $b) @foreach($b ?? [] as $d) @php($a = $a + $d) @endforeach @endforeach {{ $a }}',
                ['c'],
            ],
            'item of a loop' => [
                '{% for a in b %} {% set a = a|upper %} {{ a }} {% endfor %} {{ a }}',
                '@foreach($b ?? [] as $a2) @php($a2 = Str::upper($a2)) {{ $a2 }} @endforeach {{ $a }}',
                ['b', 'a'],
            ],
            'item with the name of an assignment' => [
                '{% set a = 1 %} {% for a in b %} {{ a }} {% endfor %} {{ a }}',
                '@php($a = 1) @foreach($b ?? [] as $a2) {{ $a2 }} @endforeach {{ $a }}',
                ['b'],
            ],
            'part of a loop for an empty list' => [
                '{% set a = 1 %} {% for b in c %} {% else %} {% set a = 2 %} {{ a }} {% endfor %} {{ a }}',
                '@php($a = 1) @forelse($c ?? [] as $b) @empty @php($a = 2) {{ $a }} @endforelse {{ $a }}',
                ['c'],
            ],
            'function with the name of an assignment' => [
                '{% set a = 1 %}{{ b|map(a => a * 2)|join }}{{ a }}',
                "@php(\$a = 1){{ Value::items(\$b)->map(fn (\$a2) => \$a2 * 2)->join('') }}{{ \$a }}",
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
            'path that can end early' => ['a?.b', "data_get(\$a, 'b')"],
            'path with a key from a variable' => ['a[b.c].d', "data_get(data_get(\$a ?? null, [data_get(\$b ?? null, 'c')]), 'd')", ['a', 'b']],
            'path with a key from a variable after a dot' => ['a.(b)', 'data_get($a ?? null, [$b ?? null])', ['a', 'b']],
            'path from a filter' => ['a|first.name', "data_get(Value::items(\$a)->first(), 'name')"],
            'path from a list' => ["['a', b][c]", "data_get(['a', \$b ?? null], [\$c ?? null])", ['b', 'c']],
            'value to fall back on' => ["a|default('b')", "Value::isPresent(\$a ?? null) ? \$a : 'b'"],
            'value to fall back on in a path' => [
                'a.b|default(c)',
                "Value::isPresent(data_get(\$a ?? null, 'b')) ? data_get(\$a, 'b') : \$c",
                ['a', 'c'],
            ],
            'value to fall back on without one' => ['a|default', "\$a ?? ''"],
            'value to fall back on for null' => ["a ?? b.c ?? 'd'", "\$a ?? (data_get(\$b ?? null, 'c') ?? 'd')", ['a', 'b']],
            'value to fall back on by name' => ["a|default(default='b')", "Value::isPresent(\$a ?? null) ? \$a : 'b'"],
            'choice' => ["a ? 'b' : 'c'", "(\$a ?? null) ? 'b' : 'c'"],
            'choice without another value' => ["a ? 'b'", "(\$a ?? null) ? 'b' : ''"],
            'choice of the value itself' => ["a ?: 'b'", "(\$a ?? null) ? \$a : 'b'"],
            'choice of the value itself with a space' => ["a ? : 'b'", "(\$a ?? null) ? \$a : 'b'"],
            'choice between several values' => ["a ? 'a' : b ? 'b' : 'c'", "(\$a ?? null) ? 'a' : ((\$b ?? null) ? 'b' : 'c')", ['a', 'b']],
            'choice by a choice' => ["(a ? b : c) ? 'd' : 'e'", "((\$a ?? null) ? (\$b ?? null) : (\$c ?? null)) ? 'd' : 'e'", ['a', 'b', 'c']],
            'choice by a value to fall back on' => ["(a ?? b) ? 'c' : 'd'", "(\$a ?? (\$b ?? null)) ? 'c' : 'd'", ['a', 'b']],
            'joined values' => ["a ~ ' (' ~ b.c ~ ')'", "\$a . ' (' . data_get(\$b, 'c') . ')'", ['a', 'b']],
            'joined sum' => ['a ~ (b + 1)', '$a . $b + 1', ['a', 'b']],
            'text with values' => ['"a #{a} #{b.c|upper}"', "'a ' . \$a . ' ' . Str::upper(data_get(\$b, 'c'))", ['a', 'b']],
            'sum' => ['a + 1 - b * 2', '$a + 1 - $b * 2', ['a', 'b']],
            'sum between brackets' => ['(a + 1) * -b / 2 % 3', '($a + 1) * -$b / 2 % 3', ['a', 'b']],
            'division without decimals' => ['a // 2', 'intval(floor($a / 2))'],
            'power' => ['a ** 2', 'pow($a, 2)'],
            'number below zero' => ['-(a - 1) - -5 + +a', '-($a - 1) - -5 + $a'],
            'number below zero with a filter' => ['-a|abs', '-abs($a)'],
            'number with decimals' => ['a * 1.21', '$a * 1.21'],
            'true or false' => ["a == 'b'", "\$a == 'b'"],
            'several conditions' => ['a and not b', '($a ?? null) && ! ($b ?? null)', ['a', 'b']],
            'texts' => ['a|upper|trim ~ a|lower', 'trim(Str::upper($a)) . Str::lower($a)'],
            'capitals' => ['a|capitalize ~ a|title', 'Str::ucfirst(Str::lower($a)) . Str::title($a)'],
            'trimmed text' => ["a|trim('/') ~ a|trim(side='left') ~ a|trim('.', 'right')", "trim(\$a, '/') . ltrim(\$a) . rtrim(\$a, '.')"],
            'text without tags' => ["a|striptags ~ a|striptags('<b>')", "strip_tags(\$a) . strip_tags(\$a, chr(60).'b'.chr(62))"],
            'replacement' => ["a|replace({'b': 'c', '%d%': d})", "strtr(\$a, ['b' => 'c', '%d%' => \$d])", ['a', 'd']],
            'address' => ['a|url_encode', 'rawurlencode($a)'],
            'format' => ["'%s: %05d, %.2f%%'|format(a, a, a)", "sprintf('%s: %05d, %.2f%%', \$a, \$a, \$a)"],
            'length' => ['a|length', 'Value::count($a)'],
            'first and last item' => ['a|first ~ a|last', 'Value::items($a)->first() . Value::items($a)->last()'],
            'joined items' => [
                "a|join(', ') ~ a|join ~ a|join(', ', ' and ')",
                "Value::items(\$a)->join(', ') . Value::items(\$a)->join('') . Value::items(\$a)->join(', ', ' and ')",
            ],
            'joined items after other filters' => [
                "a|filter(b => b.c)|map(b => b.d)|sort|join(', ')",
                "Value::items(\$a)->filter(fn (\$b) => data_get(\$b, 'c'))->map(fn (\$b) => data_get(\$b, 'd'))->sort()->join(', ')",
            ],
            'joined items with another value' => [
                'a|map((b, c) => c ~ b ~ d)|join',
                "Value::items(\$a)->map(fn (\$b, \$c) => \$c . \$b . (\$d ?? null))->join('')",
                ['a', 'd'],
            ],
            'joined items by a key' => ["a|column('b')|join(', ')", "Value::items(\$a)->pluck('b')->join(', ')"],
            'joined keys' => ["a|keys|join(', ')", "Value::items(\$a)->keys()->join(', ')"],
            'joined lists' => [
                "a|merge([b])|reverse|join(', ')",
                "Value::items(array_reverse(Value::items(\$a)->merge([\$b])->all()))->join(', ')",
                ['a', 'b'],
            ],
            'joined parts of a text' => [
                "a|split(',')|join(' ') ~ a|split(',', 2)|join(' ')",
                "Value::items(explode(',', \$a))->join(' ') . Value::items(explode(',', \$a, 2))->join(' ')",
            ],
            'joined characters twig finds in a slice' => ["a|slice(1, 2)|join(', ')", "Value::items(Value::slice(\$a, 1, 2))->join(', ')"],
            'sorted items' => [
                'a|sort((b, c) => b.d <=> c.d)|first.name',
                "data_get(Value::items(\$a)->sort(fn (\$b, \$c) => data_get(\$b, 'd') <=> data_get(\$c, 'd'))->first(), 'name')",
            ],
            'found item' => ['a|find(b => b.c > 1).d', "data_get(Value::items(\$a)->first(fn (\$b) => data_get(\$b, 'c') > 1), 'd')"],
            'sum of items' => ['a|reduce((b, c) => b + c.d, 0)', "Value::items(\$a)->reduce(fn (\$b, \$c) => \$b + data_get(\$c, 'd'), 0)"],
            'part of a text or list' => [
                'a[1:2] ~ a[:2] ~ a[1:]|join',
                "Value::slice(\$a, 1, 2) . Value::slice(\$a, 0, 2) . Value::items(Value::slice(\$a, 1))->join('')",
            ],
            'numbers' => ['a|abs + a|round + a|round(2)', 'abs($a) + round($a) + round($a, 2)'],
            'numbers rounded up and down' => ["a|round(0, 'ceil') + a|round(method='floor')", 'ceil($a) + floor($a)'],
            'number with separators' => [
                "a|number_format ~ a|number_format(2) ~ a|number_format(2, ',', '.')",
                "number_format(\$a) . number_format(\$a, 2) . number_format(\$a, 2, ',', '.')",
            ],
            'number with a separator by name' => ["a|number_format(thousand_sep=' ')", "number_format(\$a, 0, '.', ' ')"],
            'date' => [
                "a|date ~ a|date('d.m.Y') ~ a|date('H:i', 'Europe/Amsterdam')",
                "Value::date(\$a)->format('F j, Y H:i') . Value::date(\$a)->format('d.m.Y') . Value::date(\$a, 'Europe/Amsterdam')->format('H:i')",
            ],
            'date of now' => ["'now'|date('Y')", "Value::date('now')->format('Y')", []],
            'date after a while' => ["a|date_modify('+1 day')|date('Y')", "Value::date(Value::date(\$a)->modify('+1 day'))->format('Y')"],
            'date as a value' => ["date(a) > date('now') ? 'b' : 'c'", "Value::date(\$a ?? null) > Value::date('now') ? 'b' : 'c'"],
            'highest and lowest' => ['max(1, a) ~ min(a)', 'max(1, $a) . min(Value::items($a)->all())'],
            'characters blade reads' => [
                'a|default(\'@if(b) {{ \\\'"<\')',
                "Value::isPresent(\$a ?? null) ? \$a : chr(64).'if(b) '.chr(123).chr(123).' '.chr(39).chr(34).chr(60)",
            ],
            'signs a text writes with a backslash' => ['a|default("b\n\\\c")', "Value::isPresent(\$a ?? null) ? \$a : 'b'.chr(10).chr(92).'c'"],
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
            'value' => ['a.b', "data_get(\$a ?? null, 'b')"],
            'opposite' => ['not a', '! ($a ?? null)'],
            'several values' => [
                '(a or b) and not (c and d)',
                '(($a ?? null) || ($b ?? null)) && ! (($c ?? null) && ($d ?? null))',
                ['a', 'b', 'c', 'd'],
            ],
            'values without brackets' => [
                'a or b and c or d',
                '($a ?? null) || (($b ?? null) && ($c ?? null)) || ($d ?? null)',
                ['a', 'b', 'c', 'd'],
            ],
            'choice' => ['a ? b : c', '($a ?? null) ? ($b ?? null) : ($c ?? null)', ['a', 'b', 'c']],
            'value to fall back on' => ['a ?? false', '$a ?? false'],
            'value to fall back on with another condition' => ['(a ?? b) and c', '($a ?? ($b ?? null)) && ($c ?? null)', ['a', 'b', 'c']],
            'same value' => ["a == 'b'", "(\$a ?? null) == 'b'"],
            'other value' => ['a != 2', '($a ?? null) != 2'],
            'same value and type' => ['a === 2 or a !== b', '($a ?? null) === 2 || ($a ?? null) !== ($b ?? null)', ['a', 'b']],
            'size' => ['a.b >= 100', "data_get(\$a ?? null, 'b') >= 100"],
            'size of a variable' => ['a < b + 1', '($a ?? null) < ($b ?? null) + 1', ['a', 'b']],
            'value in a list' => ["a in ['b', 'c',]", "in_array(\$a ?? null, ['b', 'c'])"],
            'value not in a list' => ["'b' not in a", "! Value::includes(\$a ?? null, 'b')"],
            'value between numbers' => ['a in 1..5', 'in_array($a ?? null, range(1, 5))'],
            'start and end' => ["a starts with 'b' or a ends with 'c'", "Str::startsWith(\$a ?? null, 'b') || Str::endsWith(\$a ?? null, 'c')"],
            'pattern' => ["a matches '/^b+\$/i'", "Str::isMatch('/^b+\$/i', \$a ?? null)"],
            'defined' => ['a is defined', '($a ?? null) !== null'],
            'not defined' => ['a.b is not defined', "data_get(\$a ?? null, 'b') === null"],
            'null' => ['a is null or a is not none', '($a ?? null) === null || ($a ?? null) !== null'],
            'true' => ['a is true or a is not false', '($a ?? null) === true || ($a ?? null) !== false'],
            'empty' => ['a is empty', 'Value::isMissing($a ?? null)'],
            'not empty' => ['a.b is not empty', "Value::isPresent(data_get(\$a ?? null, 'b'))"],
            'iterable' => ['a is iterable or b is not iterable', 'is_iterable($a ?? null) || ! is_iterable($b ?? null)', ['a', 'b']],
            'odd' => ['a is odd', '($a ?? null) % 2 !== 0'],
            'even' => ['a|length is even', 'Value::count($a ?? null) % 2 === 0'],
            'divisible' => ['a is divisible by(3)', '($a ?? null) % 3 === 0'],
            'not divisible' => ['a is not divisible by 3', '($a ?? null) % 3 !== 0'],
            'same as' => ["a is same as('b') or a is not same as(b)", "(\$a ?? null) === 'b' || (\$a ?? null) !== (\$b ?? null)", ['a', 'b']],
            'items that pass a condition' => [
                'a|filter(b => b.c)|length > 1',
                "Value::count(Value::items(\$a ?? null)->filter(fn (\$b) => data_get(\$b, 'c'))->all()) > 1",
            ],
            'filter' => ["a|lower == 'b'", "Str::lower(\$a ?? null) == 'b'"],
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
            'html' => ['{{ a|raw }}', '{!! $a !!}', ['a']],
            'choice' => ['{{ a ? "b" : "c" }}', "{{ (\$a ?? null) ? 'b' : 'c' }}", ['a']],
            'condition' => ['{% if a == "b" %}c{% endif %}', "{{ (\$a ?? null) == 'b' ? 'c' : '' }}", ['a']],
            'condition with a choice' => [
                '{% if a %}b {{ c ?: d }}{% endif %}',
                "{!! ((\$a ?? null) ? 'b '.e((\$c ?? null) ? \$c : \$d) : '') !!}",
                ['a', 'c', 'd'],
            ],
            'condition with other parts' => [
                '{% if a %}{{ b }}{% elseif c %}{{ c }}{% else %}d{% endif %}',
                "{{ (\$a ?? null) ? \$b : ((\$c ?? null) ? \$c : 'd') }}",
                ['a', 'c', 'b'],
            ],
            'comment' => ['a{# b #}c', 'ac', []],
        ];
    }

    /**
     * HTML that Twig reads and the converter does not support.
     *
     * @return array<string, array{0: string, 1?: list<string>}>
     */
    public static function unsupported(): array
    {
        $block = fn (string $start, string $end): array => ["{% {$start} %}b{% {$end} %}", ["{% {$start} %}", "{% {$end} %}"]];

        return [
            'filter' => ['{{ a|json_encode }}'],
            'filter with too much' => ['{{ a|upper(1) }}'],
            'filter with an unknown option' => ["{{ a|join(', ', b='c') }}"],
            'filter for numbers on a text' => ["{{ 'a'|abs }}"],
            'html with an option' => ['{{ a|raw(1) }}'],
            'line breaks with an option' => ['{{ a|nl2br(1) }}'],
            'text escaped for a script' => ["{{ a|e('js') }}"],
            'text escaped in a way that varies' => ['{{ a|e(b) }}'],
            'replacement from a variable' => ['{{ a|replace(b) }}'],
            'format with a name' => ["{{ '%s'|format(a=b) }}"],
            'split without a separator' => ["{{ a|split('')|join }}"],
            'spaces off a side that varies' => ['{{ a|trim(side=b) }}'],
            'number rounded in a way that varies' => ['{{ a|round(0, b) }}'],
            'number rounded up with decimals' => ["{{ a|round(2, 'ceil') }}"],
            'number rounded down with decimals' => ["{{ a|round(2, 'floor') }}"],
            'date moved by nothing' => ["{{ a|date_modify|date('Y') }}"],
            'column without a name' => ['{{ a|column|join }}'],
            'merge without a list' => ['{{ a|merge|join }}'],
            'rows without a size' => ['{{ a|batch|length }}'],
            'rows that are filled up' => ["{{ a|batch(2, 'b')|length }}"],
            'part without a start' => ['{{ a|slice|join }}'],
            'items that pass nothing' => ['{{ a|filter|join }}'],
            'items that pass a function by name' => ['{{ a|map(b)|join }}'],
            'found item without a function' => ['{{ a|find }}'],
            'test' => ['{% if a is string %}b{% endif %}', ['{% if a is string %}', '{% endif %}']],
            'test for a filter that is there' => ['{{ a|upper is defined }}'],
            'function' => ['{{ a(1) }}'],
            'function with too much' => ['{{ range(1, 2, 3, 4)|join }}'],
            'other template' => ["{{ include('a.html') }}"],
            'method' => ['{{ a.b() }}'],
            'path from a text' => ["{{ 'a'.b }}"],
            'key a view cannot have' => ["{{ a['*'] }}"],
            'list' => ["{{ ['a'] }}"],
            'list with keys' => ['{{ {a: 1} }}'],
            'list with a key that is a sign' => ['{{ {+: 1}|length }}'],
            'list with keys without a comma' => ['{{ {a: 1 b: 2}|length }}'],
            'list with a key of its own that is no name' => ["{{ {'a'}|length }}"],
            'list to escape' => ["{{ ['a']|e }}"],
            'text with a list' => ["{{ 'a' ~ ['b'] }}"],
            'sum with a list' => ['{{ [1] + [2] }}'],
            'text below zero' => ["{{ -'a' }}"],
            'empty expression' => ['{{ }}'],
            'pattern from a variable' => ['{% if a matches b %}{% endif %}', ['{% if a matches b %}', '{% endif %}']],
            'pattern with a mistake' => ["{% if a matches '/(/' %}{% endif %}", ["{% if a matches '/(/' %}", '{% endif %}']],
            'start with nothing' => ["{% if a starts with '' %}{% endif %}", ["{% if a starts with '' %}", '{% endif %}']],
            'text with quotes in a value' => ['{{ "a #{b["c"]}" }}'],
            'text with a value without an end' => ['{{ "a #{b" }}'],
            'text with a value that is no name' => ['{{ "a #{+}" }}'],
            'text with the number of a letter' => ["{{ a ~ '\\x41' }}"],
            'number with an exponent' => ['{{ a * 1e3 }}'],
            'word that is no name' => ['{{ a + in }}'],
            'name laravel uses' => ['{{ message }}'],
            'name twig gives a template' => ['{{ _self }}'],
            'position outside of a loop' => ['{{ loop.index }}'],
            'loop as a value' => ['{% for a in [1] %}{{ loop }}{% endfor %}', ['{{ loop }}']],
            'unknown property of a loop' => ['{% for a in [1] %}{{ loop.changed }}{% endfor %}', ['{{ loop.changed }}']],
            'position of a loop that is not there' => ['{% for a in [1] %}{{ loop.parent.loop.index }}{% endfor %}', ['{{ loop.parent.loop.index }}']],
            'values in turns without any' => ['{% for a in [1] %}{{ cycle([], 1) }}{% endfor %}', ['{{ cycle([], 1) }}']],
            'values in turns from a variable' => ['{{ cycle(a, 1) }}'],
            'loop with a condition' => $block('for a in b if a.c', 'endfor'),
            'loop with three names' => $block('for a, b, c in d', 'endfor'),
            'assignment of several values' => ['{% set a, b = 1, 2 %}'],
            'assignment to a name laravel uses' => ['{% set message = 1 %}'],
            'variable with contents' => $block('set a', 'endset'),
            'macro' => $block('macro a(b)', 'endmacro'),
            'names' => $block('with {a: 1}', 'endwith'),
            'filter for contents' => $block('apply upper', 'endapply'),
            'escaping for contents' => $block('autoescape false', 'endautoescape'),
            'block' => $block('block a', 'endblock'),
            'block without an end' => ["{% block a 'b' %}"],
            'names in a block' => ['{% block a %}{{ b }}{% endblock %}', ['{% block a %}', '{{ b }}', '{% endblock %}']],
            'other file' => ["{% include 'a.html' %}"],
            'layout' => ["{% extends 'a.html' %}"],
            'condition as jinja writes it' => [
                '{% if true %}{% elif a %}{% endif %}',
                ['{% elif a %}'],
            ],
            'quote without an end' => ["{{ a' }}"],
        ];
    }
}
