<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Converter\Translation\Syntaxes;

use Bjnstnkvc\Mjml\Converter\Translation\Syntaxes\Handlebars;
use Bjnstnkvc\Mjml\Converter\Values\Expression;
use Bjnstnkvc\Mjml\Converter\Writing\Writer;
use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\Concerns\TranslatesMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class HandlebarsTest extends TestCase
{
    use ComparesWithMjml;
    use TranslatesMjml;

    /**
     * Path of the fixture, without its extension.
     */
    private const string FIXTURE = __DIR__.'/../../../../Fixtures/Converter/order.handlebars';

    #[Test]
    public function it_converts_an_email_that_renders_as_handlebars_and_mjml_do(): void
    {
        /** @var array<string, mixed> $data */
        $data = File::json(self::FIXTURE.'.json');

        $translation = $this->translate(File::get(self::FIXTURE.'.mjml'), new Handlebars);

        $this->assertSame([], $translation->unsupported());
        $this->assertSame(
            ['language', 'order', 'dark', 'vip', 'name', 'coupons', 'messages', 'countries'],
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
        $translation = $this->translate("<mj-text>{$html}</mj-text>", new Handlebars);

        $this->assertSame("<mj-text>{$blade}</mj-text>", $this->line($translation));
        $this->assertSame($variables, $translation->variables);
        $this->assertSame([], $translation->unsupported());
    }

    /**
     * @param  list<string>  $variables
     */
    #[Test]
    #[DataProvider('attributes')]
    public function it_translates_an_attribute_of_a_component(string $value, string $blade, array $variables): void
    {
        $translation = $this->translate("<mj-text css-class='{$value}'>a</mj-text>", new Handlebars);

        $this->assertSame("<mj-text css-class=\"{$blade}\">a</mj-text>", $this->line($translation));
        $this->assertSame($variables, $translation->variables);
        $this->assertSame([], $translation->unsupported());
    }

    /**
     * @param  list<string>  $unsupported
     */
    #[Test]
    #[DataProvider('unsupported')]
    public function it_keeps_what_it_does_not_support_as_text(string $html, string $blade, array $unsupported): void
    {
        $translation = $this->translate("<mj-text>{$html}</mj-text>", new Handlebars);

        $this->assertSame("<mj-text>{$blade}</mj-text>", $this->line($translation));
        $this->assertSame($unsupported, Arr::map($translation->unsupported(), fn (Expression $expression): string => $expression->text));
        $this->assertSame([], $translation->variables);
        $this->assertSame($html, Blade::render($blade));
    }

    /**
     * HTML, with its translation and the variables it needs.
     *
     * @return array<string, array{0: string, 1: string, 2?: list<string>}>
     */
    public static function texts(): array
    {
        return [
            'name' => ['{{name}}', '{{ $name }}', ['name']],
            'path' => ['{{order.number}}', "{{ data_get(\$order, 'number') }}", ['order']],
            'path with slashes' => ['{{order/number}}', "{{ data_get(\$order, 'number') }}", ['order']],
            'path with brackets' => ['{{order.[line items].[0]}}', "{{ data_get(\$order, 'line items.0') }}", ['order']],
            'path from here' => ['{{this.name}} {{./name}}', '{{ $name }} {{ $name }}', ['name']],
            'path from the root' => ['{{@root.name}}', '{{ $name }}', ['name']],
            'html' => ['{{{note}}} {{&note}}', '{!! $note !!} {!! $note !!}', ['note']],
            'length' => ['{{items.length}}', '{{ Value::length($items) }}', ['items']],
            'lookup in the list of a loop' => [
                '{{#each names}}{{lookup ../names this}}{{/each}}',
                '@foreach($names ?? [] as $name){{ data_get($names ?? null, [$name]) }}@endforeach',
                ['names'],
            ],
            'lookup' => [
                '{{lookup names id}} {{lookup names "first"}} {{lookup (lookup names 0) id}}',
                "{{ data_get(\$names ?? null, [\$id ?? null]) }} {{ data_get(\$names, 'first') }} {{ data_get(data_get(\$names ?? null, '0'), [\$id ?? null]) }}",
                ['names', 'id'],
            ],
            'comments' => ['a{{! b }}{{!-- {{c}} --}}{{log d}}', 'a{{-- b --}}{{-- {{c}} --}}{{-- log d --}}'],
            'comment that ends one of blade' => ['{{!-- a --}} --}}', '{{-- a --}} --}}'],
            'comment with directives' => ['{{! @verbatim }}', '{{-- @ verbatim --}}'],
            'escaped expression' => ['\\{{name}}', '@{{name}}'],
            'escaped backslash' => ['\\\\{{name}}', '\\{{ $name }}', ['name']],
            'spaces it takes away' => ["a  {{~name~}}\n b", 'a{{ $name }}b', ['name']],
            'condition' => ['{{#if vip}}a{{/if}}', "@if(Value::isTruthy(\$vip ?? null))a{{ '' }}@endif", ['vip']],
            'condition with other parts' => [
                '{{#if a}} b {{else if c}} d {{else unless e}} f {{else}} g {{/if}}',
                '@if(Value::isTruthy($a ?? null)) b @elseif(Value::isTruthy($c ?? null)) d @elseif(Value::isFalsy($e ?? null)) f @else g @endif',
                ['a', 'c', 'e'],
            ],
            'condition with a sign for its other part' => [
                '{{#unless a}} b {{^}} c {{/unless}}',
                '@if(Value::isFalsy($a ?? null)) b @else c @endif',
                ['a'],
            ],
            'condition that lets zero through' => [
                '{{#if a includeZero=true}} b {{/if}} {{#unless a includeZero=true}} c {{/unless}} {{#if a includeZero=false}} d {{/if}}',
                '@if(Value::isPresent($a ?? null)) b @endif @if(Value::isMissing($a ?? null)) c @endif @if(Value::isTruthy($a ?? null)) d @endif',
                ['a'],
            ],
            'loop' => [
                '{{#each products}} {{name}} {{this.name}} {{../name}} {{this}} {{/each}}',
                "@foreach(\$products ?? [] as \$product) {{ data_get(\$product, 'name') }} {{ data_get(\$product, 'name') }} {{ \$name }} {{ \$product }} @endforeach",
                ['products', 'name'],
            ],
            'loop with another part' => [
                '{{#each products}} {{name}} {{else}} {{name}} {{/each}}',
                "@forelse(\$products ?? [] as \$product) {{ data_get(\$product, 'name') }} @empty {{ \$name }} @endforelse",
                ['products', 'name'],
            ],
            'loop in a path' => [
                '{{#each order.lines}} {{.}} {{/each}}',
                "@foreach(data_get(\$order ?? null, 'lines') ?? [] as \$line) {{ \$line }} @endforeach",
                ['order'],
            ],
            'loop with names' => [
                '{{#each products as |product id|}} {{product.name}} {{id}} {{name}} {{/each}}',
                "@foreach(\$products ?? [] as \$id => \$product) {{ data_get(\$product, 'name') }} {{ \$id }} {{ data_get(\$product, 'name') }} @endforeach",
                ['products'],
            ],
            'loop with its key' => [
                '{{#each products}} {{@key}} {{/each}}',
                '@foreach($products ?? [] as $key => $product) {{ $key }} @endforeach',
                ['products'],
            ],
            'loop with its position' => [
                '{{#each products}} {{@index}} {{@first}} {{#if @first}} a {{/if}} {{#unless @last}} b {{/unless}} {{/each}}',
                "@foreach(\$products ?? [] as \$product) {{ \$loop->index }} {{ \$loop->first ? 'true' : 'false' }} @if(\$loop->first) a @endif @if(! \$loop->last) b @endif @endforeach",
                ['products'],
            ],
            'loop in a loop' => [
                '{{#each rows}} {{#each cells}} {{@../index}} {{@../key}} {{../../name}} {{/each}} {{/each}}',
                "@foreach(\$rows ?? [] as \$key => \$row) @foreach(data_get(\$row, 'cells') ?? [] as \$cell) {{ \$loop->parent->index }} {{ \$key }} {{ \$name }} @endforeach @endforeach",
                ['rows', 'name'],
            ],
            'loop next to a variable with the name of its items' => [
                '{{#each products}} {{name}} {{/each}} {{product}}',
                "@foreach(\$products ?? [] as \$product2) {{ data_get(\$product2, 'name') }} @endforeach {{ \$product }}",
                ['products', 'product'],
            ],
            'loop without a plural' => [
                '{{#each news}} {{.}} {{/each}}',
                '@foreach($news ?? [] as $item) {{ $item }} @endforeach',
                ['news'],
            ],
            'value to look in' => [
                '{{#with address}} {{city}} {{../name}} {{else}} {{name}} {{/with}}',
                "@if(Value::isPresent(\$address ?? null)) {{ data_get(\$address, 'city') }} {{ \$name }} @else {{ \$name }} @endif",
                ['address', 'name'],
            ],
            'value to look in with a name' => [
                '{{#with order.address as |home|}} {{home.city}} {{/with}}',
                "@if(Value::isPresent(data_get(\$order ?? null, 'address'))) {{ data_get(\$order, 'address.city') }} @endif",
                ['order'],
            ],
            'value to look in twice' => [
                '{{#with address}} {{#with this}} {{../name}} {{/with}} {{/with}}',
                '@if(Value::isPresent($address ?? null)) @if(Value::isPresent($address ?? null)) {{ $name }} @endif @endif',
                ['address', 'name'],
            ],
            'words blade would read along' => [
                'a{{#if b}}c{{/if}}d {{#if b}} e {{/if}} (f) @{{#if b}} g {{/if}}',
                "a{{ '' }}@if(Value::isTruthy(\$b ?? null))c{{ '' }}@endif{{ '' }}d @if(Value::isTruthy(\$b ?? null)) e @endif{{ '' }} (f) {!! '@' !!}@if(Value::isTruthy(\$b ?? null)) g @endif",
                ['b'],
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
            'name' => ['a {{name}}', 'a {{ $name }}', ['name']],
            'html' => ['{{{name}}}', '{!! $name !!}', ['name']],
            'sign in front of a name' => ['john@{{name}}', 'john&#64;{{ $name }}', ['name']],
            'condition' => ['{{#if a}}b{{/if}}', "{{ Value::isTruthy(\$a ?? null) ? 'b' : '' }}", ['a']],
            'condition with other parts' => [
                '{{#if a}}{{b}}{{else if c}}d{{else}}e{{/if}}',
                "{{ Value::isTruthy(\$a ?? null) ? \$b : (Value::isTruthy(\$c ?? null) ? 'd' : 'e') }}",
                ['a', 'c', 'b'],
            ],
            'condition with several values' => [
                '{{#if a}}b {{c}} {{{d}}}{{/if}}',
                "{!! (Value::isTruthy(\$a ?? null) ? 'b '.e(\$c).' '.\$d : '') !!}",
                ['a', 'c', 'd'],
            ],
            'condition in a condition' => [
                '{{#if a}}b {{#unless c}}d{{/unless}}{{/if}}',
                "{!! (Value::isTruthy(\$a ?? null) ? 'b '.(Value::isFalsy(\$c ?? null) ? 'd' : '') : '') !!}",
                ['a', 'c'],
            ],
            'condition with characters blade reads' => [
                '{{#if a}}@if(b):"{{/if}}',
                "{!! (Value::isTruthy(\$a ?? null) ? '&#64;if(b):&#34;' : '') !!}",
                ['a'],
            ],
            'comment' => ['a{{! b }}c', 'ac', []],
        ];
    }

    /**
     * HTML that Handlebars reads and the converter does not support.
     *
     * @return array<string, array{string, string, list<string>}>
     */
    public static function unsupported(): array
    {
        return [
            'helper' => ['{{upper name}}', '@{{upper name}}', ['{{upper name}}']],
            'helper with an option' => ['{{name size=2}}', '@{{name size=2}}', ['{{name size=2}}']],
            'helper in a condition' => [
                '{{#if (eq a b)}}{{c}}{{else}}{{d}}{{/if}}',
                '@{{#if (eq a b)}}@{{c}}@{{else}}@{{d}}@{{/if}}',
                ['{{#if (eq a b)}}', '{{c}}', '{{else}}', '{{d}}', '{{/if}}'],
            ],
            'helper in another part' => [
                '{{#if a}}{{b}}{{else if (eq c d)}}{{/if}}',
                '@{{#if a}}@{{b}}@{{else if (eq c d)}}@{{/if}}',
                ['{{#if a}}', '{{b}}', '{{else if (eq c d)}}', '{{/if}}'],
            ],
            'block of your own' => [
                '{{#list a}}{{b}}{{/list}}',
                '@{{#list a}}@{{b}}@{{/list}}',
                ['{{#list a}}', '{{b}}', '{{/list}}'],
            ],
            'section' => ['{{#a}}{{b}}{{/a}}', '@{{#a}}@{{b}}@{{/a}}', ['{{#a}}', '{{b}}', '{{/a}}']],
            'inverted section' => ['{{^a}}b{{/a}}', '@{{^a}}b@{{/a}}', ['{{^a}}', '{{/a}}']],
            'partial' => ['{{> footer}}', '@{{> footer}}', ['{{> footer}}']],
            'other option' => ['{{#if a b=true}}{{/if}}', '@{{#if a b=true}}@{{/if}}', ['{{#if a b=true}}', '{{/if}}']],
            'option with a value' => [
                '{{#if a includeZero=b}}{{/if}}',
                '@{{#if a includeZero=b}}@{{/if}}',
                ['{{#if a includeZero=b}}', '{{/if}}'],
            ],
            'loop with an option' => ['{{#each a b=1}}{{/each}}', '@{{#each a b=1}}@{{/each}}', ['{{#each a b=1}}', '{{/each}}']],
            'loop with a condition for its other part' => [
                '{{#each a}}{{else if b}}{{/each}}',
                '@{{#each a}}@{{else if b}}@{{/each}}',
                ['{{#each a}}', '{{else if b}}', '{{/each}}'],
            ],
            'loop in the other part of a condition' => [
                '{{#if a}}{{else each b}}{{/if}}',
                '@{{#if a}}@{{else each b}}@{{/if}}',
                ['{{#if a}}', '{{else each b}}', '{{/if}}'],
            ],
            'two other parts' => [
                '{{#if a}}{{else}}b{{else}}{{/if}}',
                '@{{#if a}}@{{else}}b@{{else}}@{{/if}}',
                ['{{#if a}}', '{{else}}', '{{/if}}'],
            ],
            'two names' => ['{{#with a as |b c|}}{{/with}}', '@{{#with a as |b c|}}@{{/with}}', ['{{#with a as |b c|}}', '{{/with}}']],
            'condition with a name' => ['{{#if a as |b|}}{{/if}}', '@{{#if a as |b|}}@{{/if}}', ['{{#if a as |b|}}', '{{/if}}']],
            'condition without a value' => ['{{#if}}{{/if}}', '@{{#if}}@{{/if}}', ['{{#if}}', '{{/if}}']],
            'lookup without a key' => ['{{lookup a}}', '@{{lookup a}}', ['{{lookup a}}']],
            'lookup in a text' => ['{{lookup "a" b}}', '@{{lookup "a" b}}', ['{{lookup "a" b}}']],
            'lookup by a helper' => ['{{lookup a (b)}}', '@{{lookup a (b)}}', ['{{lookup a (b)}}']],
            'lookup of a key a view cannot have' => ['{{lookup a "*"}}', '@{{lookup a "*"}}', ['{{lookup a "*"}}']],
            'key a view cannot have' => ["{{a.[b']}}", "@{{a.[b']}}", ["{{a.[b']}}"]],
            'path that goes on from here halfway' => ['{{a.this.b}}', '@{{a.this.b}}', ['{{a.this.b}}']],
            'path above the email' => ['{{../a}}', '@{{../a}}', ['{{../a}}']],
            'position outside of a loop' => ['{{@index}}', "{!! '{' !!}{@index}}", ['{{@index}}']],
            'data of your own' => ['{{@a}}', "{!! '{' !!}{@a}}", ['{{@a}}']],
            'whole email' => ['{{this}}', '@{{this}}', ['{{this}}']],
            'values' => ['{{true}} {{12}} {{"a"}}', '@{{true}} @{{12}} @{{"a"}}', ['{{true}}', '{{12}}', '{{"a"}}']],
            'word that is a helper' => ['{{if}}', '@{{if}}', ['{{if}}']],
            'nothing' => ['{{}}', "{!! '{' !!}{}}", ['{{}}']],
            'raw block' => ['{{{{a}}}}', "{!! '{' !!}@{{{a}}}}", ['{{{{a}}}}']],
            'block without an end' => ['{{#each a}}{{b}}', '@{{#each a}}@{{b}}', ['{{#each a}}', '{{b}}']],
            'end without a start' => ['a{{/if}}', 'a@{{/if}}', ['{{/if}}']],
            'other part without a start' => ['a{{else}}', 'a@{{else}}', ['{{else}}']],
            'code of another language' => ['{!! $a->b() !!}', '@{!! $a->b() !!}', ['{!! $a->b() !!}']],
        ];
    }
}
