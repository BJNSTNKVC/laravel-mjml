<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Converter\Translation;

use Bjnstnkvc\Mjml\Converter\Translation\Syntaxes\Handlebars;
use Bjnstnkvc\Mjml\Converter\Values\Expression;
use Bjnstnkvc\Mjml\Converter\Writing\Writer;
use Bjnstnkvc\Mjml\Tests\Concerns\TranslatesMjml;
use Bjnstnkvc\Mjml\Tests\Support\Percent;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class TranslatorTest extends TestCase
{
    use TranslatesMjml;

    #[Test]
    public function it_translates_another_template_language(): void
    {
        $translation = $this->translate(<<<'MJML'
            <mj-raw>{% for product in order.products %}</mj-raw>
            <mj-text css-class="{% if product.sale %}sale{% endif %}">{{ product.name }} for {{ name }}</mj-text>
            <mj-raw>{% else %}</mj-raw>
            <mj-text>{% if name %} {{ name }} {% else %} {{ product.name }} {% endif %} {% include a %}</mj-text>
            <mj-raw>{% endfor %}</mj-raw>
            MJML, new Percent);

        $this->assertSame(<<<'BLADE'
            @forelse(data_get($order ?? null, 'products') ?? [] as $product2)
                <mj-text css-class="{{ Value::isTruthy(data_get($product2, 'sale')) ? 'sale' : '' }}">
                    {{ data_get($product2, 'name') }} for {{ $name }}
                </mj-text>
            @empty
                <mj-text>
                    @if(Value::isTruthy($name ?? null)) {{ $name }} @else {{ data_get($product, 'name') }} @endif {% include a %}
                </mj-text>
            @endforelse
            BLADE, $this->body($translation));
        $this->assertSame(['order', 'name', 'product'], $translation->variables);
        $this->assertSame(['{% include a %}'], Arr::map($translation->unsupported(), fn (Expression $expression): string => $expression->text));
    }

    #[Test]
    #[DataProvider('blocks')]
    public function it_translates_blocks_around_components(string $mjml, string $blade): void
    {
        $this->assertSame($blade, $this->body($this->translate($mjml, new Handlebars)));
    }

    #[Test]
    public function it_translates_what_is_around_an_email(): void
    {
        $translation = $this->translate(
            "{{!-- For <mjml> guests\nand others --}}{{name}}\n{{#if guest}} a <mjml><mj-body /></mjml>{{/if}}<!-- {{b}} -->",
            new Handlebars,
        );

        $this->assertSame(<<<'BLADE'
            @use('Bjnstnkvc\Mjml\Helpers\Value')
            {{-- For <mjml> guests
            and others --}}
            @if(Value::isTruthy($guest ?? null))
                <mjml>
                    <mj-body />
                </mjml>
            @endif
            {{-- {{b}} --}}

            BLADE, Writer::translation($translation));
        $this->assertSame(['guest'], $translation->variables);
        $this->assertSame(['{{name}}'], Arr::map($translation->unsupported(), fn (Expression $expression): string => $expression->text));
    }

    #[Test]
    public function it_keeps_the_line_breaks_of_preformatted_html(): void
    {
        $blade = Writer::translation($this->translate(
            "<mj-text><pre>a\n{{#if b}}\nc {{#if b}}d{{/if}}\ne\n  {{/if}}  \nf</pre></mj-text>",
            new Handlebars,
        ));

        $this->assertStringContainsString("<pre>a\nc d\ne\nf</pre>", $this->html($blade, ['b' => true]));
    }

    #[Test]
    #[DataProvider('unsafe')]
    public function it_never_runs_what_it_does_not_translate(string $code): void
    {
        $email = fn (string $attribute): string => <<<MJML
            {$code}<mjml><mj-head><mj-title>{$code}</mj-title><mj-style>{$code}</mj-style></mj-head>
            <mj-body css-class="{$attribute}">{$code}<mj-raw>{$code}</mj-raw>
            <mj-section><mj-column><mj-text css-class="a {$attribute}">b {$code} c</mj-text></mj-column></mj-section>
            <!-- {$code} --></mj-body></mjml>{$code}
            MJML;

        $blade = Writer::translation($this->translate($email(Str::replace('"', '&quot;', $code)), new Handlebars));
        $tokens = token_get_all(Blade::compileString($blade), TOKEN_PARSE);
        $names = Arr::map($tokens, fn (array|string $token): string => is_array($token) && $token[0] === T_STRING ? $token[1] : '');

        $this->assertNotContains('phpinfo', $names);
    }

    /**
     * MJML with blocks, with what goes in the body.
     *
     * @return array<string, array{string, string}>
     */
    public static function blocks(): array
    {
        return [
            'in a tag of their own' => [
                '<mj-raw>{{#each rows}}</mj-raw><mj-section /><mj-raw>{{/each}}</mj-raw>',
                "@foreach(\$rows ?? [] as \$row)\n    <mj-section />\n@endforeach",
            ],
            'without a tag' => [
                '{{#each rows}}<mj-section />{{/each}}',
                "@foreach(\$rows ?? [] as \$row)\n    <mj-section />\n@endforeach",
            ],
            'with a tag at one side' => [
                '{{#each rows}}<mj-section /><mj-raw>{{/each}}</mj-raw>',
                "@foreach(\$rows ?? [] as \$row)\n    <mj-section />\n@endforeach",
            ],
            'several in a tag' => [
                '<mj-raw>{{#each rows}}{{#if @first}}</mj-raw><mj-section /><mj-raw>{{/if}}{{/each}}</mj-raw>',
                "@foreach(\$rows ?? [] as \$row)\n    @if(\$loop->first)\n        <mj-section />\n    @endif\n@endforeach",
            ],
            'with html in the same tag' => [
                '<mj-raw><p>a</p>{{#each rows}}<p>{{b}}</p></mj-raw><mj-section /><mj-raw>{{/each}}</mj-raw>',
                "<mj-raw><p>a</p></mj-raw>\n@foreach(\$rows ?? [] as \$row)\n    <mj-raw><p>{{ data_get(\$row, 'b') }}</p></mj-raw>\n    <mj-section />\n@endforeach",
            ],
            'with a comment in the same tag' => [
                '<mj-raw>{{! a }}{{#each rows}}</mj-raw><mj-section /><mj-raw>{{/each}}</mj-raw>',
                "<mj-raw>{{-- a --}}</mj-raw>\n@foreach(\$rows ?? [] as \$row)\n    <mj-section />\n@endforeach",
            ],
            'whole in a tag' => [
                '<mj-raw>{{#each rows}} {{b}} {{/each}}</mj-raw>',
                "<mj-raw>@foreach(\$rows ?? [] as \$row) {{ data_get(\$row, 'b') }} @endforeach</mj-raw>",
            ],
            'not supported' => [
                '<mj-raw>{{#list}}</mj-raw><mj-raw>{{a}}</mj-raw><mj-raw>{{/list}}</mj-raw><mj-raw>{{a}}</mj-raw>',
                "<mj-raw>@{{#list}}</mj-raw>\n<mj-raw>@{{a}}</mj-raw>\n<mj-raw>@{{/list}}</mj-raw>\n<mj-raw>{{ \$a }}</mj-raw>",
            ],
            'without an end' => [
                '<mj-raw>{{#each rows}}</mj-raw><mj-raw>{{a}}</mj-raw>',
                "<mj-raw>@{{#each rows}}</mj-raw>\n<mj-raw>@{{a}}</mj-raw>",
            ],
            'condition without an end' => [
                '<mj-raw>{{#if b}}</mj-raw><mj-raw>{{a}}</mj-raw>',
                "<mj-raw>@{{#if b}}</mj-raw>\n<mj-raw>{{ \$a }}</mj-raw>",
            ],
            'without a start' => [
                '<mj-raw>{{a}}</mj-raw><mj-raw>{{/each}}</mj-raw>',
                "<mj-raw>{{ \$a }}</mj-raw>\n<mj-raw>@{{/each}}</mj-raw>",
            ],
            'that end in another tag' => [
                '<mj-text>{{#each rows}} a</mj-text><mj-text>b {{/each}}</mj-text>',
                "<mj-text>@{{#each rows}} a</mj-text>\n<mj-text>b @{{/each}}</mj-text>",
            ],
            'loop in an attribute' => [
                '<mj-text css-class="{{#each rows}}{{a}}{{/each}}">b</mj-text>',
                '<mj-text css-class="&#123;{#each rows}}&#123;{a}}&#123;{/each}}">b</mj-text>',
            ],
        ];
    }

    /**
     * Contents that would run if left as they are.
     *
     * @return array<string, array{string}>
     */
    public static function unsafe(): array
    {
        return [
            'echo' => ['{{ phpinfo() }} {!! phpinfo() !!} {{{ phpinfo() }}}'],
            'echo in a block' => ['{{#if a}}{{ phpinfo() }}{{/if}}'],
            'echo in a comment' => ['{{!-- a }} {{ phpinfo() }} --}}'],
            'echo after a comment' => ['{{! --}}{{ phpinfo() }}{{!-- }} --}}'],
            'echo around a comment' => ['{{{! a }}{ phpinfo() }}'],
            'echo around several comments' => ['{!{{! a }}!{{! b }} phpinfo() !!}'],
            'directive' => ['@if(phpinfo()) @endif @php phpinfo() @endphp'],
            'directive around a comment' => ['@i{{! a }}f(phpinfo())'],
            'directive around an expression' => ['@{{a}}if(phpinfo()) @i\{{f(phpinfo())'],
            'directive after a block' => ['{{#if a}}b{{/if}}(phpinfo())'],
            'directive after another part' => ['{{#each a}} b {{else}}(phpinfo()){{/each}}'],
            'php' => ['<?php phpinfo() ?> <?= phpinfo() ?>'],
            'php around a comment' => ['<{{! a }}?php phpinfo() ?>'],
            'block without an end' => ['{{#each a}}{{#if b}}{{ phpinfo() }}'],
            'end without a start' => ['{{/each}}{{ phpinfo() }}{{else}}'],
            'blocks through each other' => ['{{#each a}}{{#if b}}{{/each}}{{ phpinfo() }}{{/if}}'],
            'name of a block' => ["{{#each a as |phpinfo()|}}{{/each}} {{#a')phpinfo()}}{{/a')phpinfo()}}"],
            'key' => ["{{a.[')phpinfo().(']}} {{lookup a \"')phpinfo().('\"}}"],
            'expression that never ends' => ['{{#if a {{ phpinfo() }}'],
            'text of another part' => ["{{#if a}}'.phpinfo().'{{else}}\\'.phpinfo().'{{/if}}"],
            'raw block' => ['{{{{a}}}} {{ phpinfo() }} {{{{/a}}}}'],
        ];
    }
}
