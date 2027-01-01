<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Converter\Writing;

use Bjnstnkvc\Mjml\Converter\Writing\Escaper;
use Bjnstnkvc\Mjml\Exceptions\InvalidMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class EscaperTest extends TestCase
{
    #[Test]
    #[DataProvider('contents')]
    public function it_escapes_html(string $html, string $escaped): void
    {
        $this->assertSame($escaped, Escaper::html($html));
        $this->assertSame($html, Blade::render($escaped));
    }

    #[Test]
    #[DataProvider('variables')]
    public function it_fills_in_variables(string $placeholder, string $blade): void
    {
        $data = ['name' => 'John & Jane', 'order' => ['number' => '42', 'line-items' => [['name' => 'Freddie']]]];
        $image = fn (string $alt): string => "<mjml><mj-body><mj-section><mj-column><mj-image alt=\"{$alt}\" /></mj-column></mj-section></mj-body></mjml>";
        $value = Str::of(Blade::render($blade, $data))->replace('&amp;', '&')->toString();

        $this->assertSame("a {$blade}.", Escaper::html("a {$placeholder}."));
        $this->assertSame("a {$blade}.", Escaper::attribute("a {$placeholder}."));
        $this->assertStringContainsString('<img alt="'.e($value).'"', $this->html($image($blade), $data));
    }

    #[Test]
    public function it_fills_in_variables_after_characters_blade_reads_along(): void
    {
        $this->assertSame("john{!! '@' !!}{{ \$name }}", Escaper::html('john@{{ name }}'));
        $this->assertSame("{!! '{' !!}{{ \$name }}", Escaper::html('{{{ name }}'));
        $this->assertSame('john&#64;{{ $name }}', Escaper::attribute('john@{{ name }}'));
        $this->assertSame('&#123;{{ $name }}', Escaper::attribute('{{{ name }}'));
    }

    #[Test]
    #[DataProvider('attributes')]
    public function it_escapes_an_attribute(string $value, string $escaped): void
    {
        $html = $this->html('<mjml><mj-body><mj-section><mj-column><mj-image alt="'.$escaped.'" /></mj-column></mj-section></mj-body></mjml>');

        $this->assertSame($escaped, Escaper::attribute($value));
        $this->assertStringContainsString('<img alt="'.e($value).'"', $html);
    }

    #[Test]
    public function it_escapes_the_directives_of_the_app(): void
    {
        Blade::directive('shout', fn (): string => 'HELLO');

        $this->assertSame("{!! '@' !!}shout", Escaper::html('@shout'));
        $this->assertSame('&#64;shout', Escaper::attribute('@shout'));
    }

    #[Test]
    #[DataProvider('mixtures')]
    public function it_never_lets_blade_run_a_mixture(string $html): void
    {
        $this->assertSame("<p>{$html}</p>", Blade::render('<p>'.Escaper::html($html).'</p>'));
    }

    #[Test]
    public function it_rejects_html_it_cannot_read(): void
    {
        $limit = (string) ini_set('pcre.backtrack_limit', '1');

        $this->expectException(InvalidMjml::class);

        try {
            Escaper::html('{{ name }}');
        } finally {
            ini_set('pcre.backtrack_limit', $limit);
        }
    }

    #[Test]
    #[DataProvider('components')]
    public function it_finds_components(string $html, bool $hasComponents): void
    {
        $this->assertSame($hasComponents, Escaper::findsComponents($html));
        $this->assertSame(! $hasComponents, Escaper::findsNoComponents($html));
    }

    /**
     * HTML, and how a view has it.
     *
     * @return array<string, array{string, string}>
     */
    public static function contents(): array
    {
        return [
            'text' => ['Hello <b>John</b>', 'Hello <b>John</b>'],
            'condition' => ['{{#if a}}{{else}}{{/if}}{% b %}', '@{{#if a}}@{{else}}@{{/if}}{% b %}'],
            'filter' => ['Hi {{ name | upper }}!', 'Hi @{{ name | upper }}!'],
            'filter over several lines' => ["{{\n  name | upper\n}}\n!", "@{{\n  name | upper\n}}\n!"],
            'filter without escaping' => ['{{{ a | b }}} {!! a() !!}', '@{{{ a | b }}} @{!! a() !!}'],
            'filter in css' => ['p{color:{{ a | b }}}', 'p{color:@{{ a | b }}}'],
            'filter after a sign' => ['john@{{ a | b }}', 'john@@{{ a | b }}'],
            'names laravel uses itself' => [
                '{{ message }}{{ app.key }}{{ this }}{{ __env }}{{ component }}',
                '@{{ message }}@{{ app.key }}@{{ this }}@{{ __env }}@{{ component }}',
            ],
            'name that is no variable' => ['{{ first name }}{{ 1st }}', '@{{ first name }}@{{ 1st }}'],
            'comment of blade' => ['{{-- John --}}', "{!! '{' !!}{-- John --}}"],
            'braces that never close' => ['{{ name', "{!! '{' !!}{ name"],
            'braces in braces' => ['{{ {{ a | b }} }}', "{!! '{' !!}{ @{{ a | b }} }}"],
            'php' => ['<?php echo 1; ?> <?= 1 ?>', "{!! '<' !!}?php echo 1; ?> {!! '<' !!}?= 1 ?>"],
            'directive' => ['@if (true) @endif', "{!! '@' !!}if (true) {!! '@' !!}endif"],
            'directive that is escaped' => ['@@if', "{!! '@' !!}{!! '@' !!}if"],
            'directive after a brace' => ['{@if', "{!! '{' !!}{!! '@' !!}if"],
            'directive in a placeholder' => ['{{ @if }}', "{!! '{' !!}{ {!! '@' !!}if }}"],
            'end of a block in a word' => ['john@endphp', "john{!! '@' !!}endphp"],
            'rule of css' => ['@media print {}', '@media print {}'],
            'rule of css with a ratio' => ['@media (min-aspect-ratio: 16/9) {}', '@media (min-aspect-ratio: 16/9) {}'],
            'directive with a comment of php' => ['@john(1 /* ) */', "{!! '@' !!}john(1 /* ) */"],
            'email address' => ['john@example.com', 'john@example.com'],
            'component' => ['<x-alert />', "{!! '<' !!}x-alert />"],
        ];
    }

    /**
     * Placeholders, and the echoes they become.
     *
     * @return array<string, array{string, string}>
     */
    public static function variables(): array
    {
        return [
            'name' => ['{{ name }}', '{{ $name }}'],
            'name without spaces' => ['{{name}}', '{{ $name }}'],
            'name over several lines' => ["{{\n  name\n}}", '{{ $name }}'],
            'name of a variable' => ['{{ $name }}', '{{ $name }}'],
            'path' => ['{{ order.number }}', "{{ data_get(\$order, 'number') }}"],
            'long path' => ['{{ order.line-items.0.name }}', "{{ data_get(\$order, 'line-items.0.name') }}"],
            'html in three braces' => ['{{{ name }}}', '{!! $name !!}'],
            'html in marks' => ['{!! name !!}', '{!! $name !!}'],
        ];
    }

    /**
     * Values of an attribute, and how a view has them.
     *
     * @return array<string, array{string, string}>
     */
    public static function attributes(): array
    {
        return [
            'text' => ['John: 1 > 0', 'John: 1 > 0'],
            'condition' => ['{{#if a}}{{else}}', '&#123;{#if a}}&#123;{else}}'],
            'filter without escaping' => ['{{{ a | b }}} {!! b() !!}', '&#123;&#123;{ a | b }}} &#123;!! b() !!}'],
            'names laravel uses itself' => ['{{ message }}{{ app.key }}', '&#123;{ message }}&#123;{ app.key }}'],
            'php' => ['<?php echo 1; ?>', '&lt;?php echo 1; ?&gt;'],
            'end of php' => ['; ?>', '; ?&gt;'],
            'directive' => ['@if(true) john@example.com', '&#64;if(true) john@example.com'],
            'classes' => ['john@class([])', 'john&#64;class([])'],
            'bound attribute' => ['a :b=c :$d', 'a &#58;b=c &#58;$d'],
            'backslash' => ['C:\\', 'C:&#92;'],
            'component' => ['<x-alert />', '&lt;x-alert />'],
        ];
    }

    /**
     * Pieces of code in a random order.
     *
     * @return array<string, array{string}>
     */
    public static function mixtures(): array
    {
        $pieces = [
            '{', '{{', '{{ message }}', '{{{', '}}', '}}}', '{!!', '!!}', '{{--', '--}}', '@', '@if', '@if(1)', '@php', '@endphp', '@verbatim',
            '@endverbatim', '@class([1])', '@json(1)', '<?php ', '<?=', '?>', ' ', '1st', '$1', '<x-foo />', '<mj-text>', "'",
        ];

        mt_srand(47);

        $mixtures = Arr::map(range(1, 200), fn (): string => implode('', Arr::map(
            range(1, 6),
            fn (): string => $pieces[mt_rand(0, count($pieces) - 1)],
        )));

        return Arr::mapWithKeys($mixtures, fn (string $mixture, int $index): array => ["{$index}: {$mixture}" => [$mixture]]);
    }

    /**
     * HTML, and whether Blade finds components in it.
     *
     * @return array<string, array{string, bool}>
     */
    public static function components(): array
    {
        return [
            'opening tag' => ['<mj-text>', true],
            'closing tag' => ['</mj-text>', true],
            'whole email' => ['<mjml>', true],
            'component of blade' => ['<x-alert />', true],
            'spaces after the bracket' => ['1 < x-1 >', true],
            'html' => ['<b>x-alert</b>', false],
        ];
    }
}
