<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Feature\Converter\Writing;

use Bjnstnkvc\Mjml\Converter\Parsing\Parser;
use Bjnstnkvc\Mjml\Converter\Translation\Script;
use Bjnstnkvc\Mjml\Converter\Translation\Syntaxes\Variables;
use Bjnstnkvc\Mjml\Converter\Translation\Translator;
use Bjnstnkvc\Mjml\Converter\Writing\Writer;
use Bjnstnkvc\Mjml\Exceptions\InvalidMjml;
use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class WriterTest extends TestCase
{
    use ComparesWithMjml;

    /**
     * Root folder of the package.
     */
    private const string ROOT = __DIR__.'/../../../..';

    #[Test]
    public function it_converts_an_email_that_renders_as_mjml_does(): void
    {
        $official = $this->fixture('tests/Fixtures/Converter/email.html');
        $blade = $this->convert($this->fixture('tests/Fixtures/Converter/email.mjml'));

        $this->assertSameMarkup($official, $this->html($blade));
    }

    #[Test]
    public function it_only_fills_in_the_variables_of_an_email(): void
    {
        $official = $this->fixture('tests/Fixtures/Converter/placeholders.html');
        $blade = $this->convert($this->fixture('tests/Fixtures/Converter/placeholders.mjml'));

        $variables = Collection::make(['locale', 'theme', 'class', 'color', 'note', 'campaign', 'id', 'name', 'link', 'domain', 'url'])
            ->mapWithKeys(fn (string $name): array => [$name => "{{ {$name} }}"])
            ->merge([
                'first_name' => '{{first_name}}',
                'intro' => '{{{ intro }}}',
                'token' => '{{{ token }}}',
                'title' => '{!! $title !!}',
                'shop' => '{!! $shop !!}',
                'order' => ['number' => '{{ order.number }}'],
                'image' => ['url' => '{{ image.url }}'],
            ]);

        $this->assertSameMarkup($official, $this->html($blade, $variables->all()));
    }

    #[Test]
    #[DataProvider('components')]
    public function it_converts_every_component(string $fixture): void
    {
        $mjml = $this->fixture($fixture);
        $blade = $this->convert($mjml);

        $this->assertSameMarkup($this->html($mjml), $this->html($blade));
    }

    #[Test]
    public function it_formats_an_email(): void
    {
        $blade = $this->convert(<<<'MJML'
            <!-- Welcome -->
            <mjml><mj-body>
            <!-- Header -->
            <mj-section css-class=header full-width><mj-column><mj-spacer></mj-spacer>
              <mj-image
                src="https://example.com/images/logo.png" alt="Freddie" title='The "logo"' href="https://example.com/welcome" />
              <mj-text>Hello John</mj-text><mj-text>
                  <ul>

                    <li>Lorem ipsum</li>
                  </ul>
              </mj-text></mj-column></mj-section></mj-body></mjml>
            MJML);

        $this->assertSame(<<<'BLADE'
            {{-- Welcome --}}
            <mjml>
                <mj-body>
                    <!-- Header -->
                    <mj-section css-class="header" full-width="">
                        <mj-column>
                            <mj-spacer />
                            <mj-image
                                src="https://example.com/images/logo.png"
                                alt="Freddie"
                                title='The "logo"'
                                href="https://example.com/welcome"
                            />
                            <mj-text>Hello John</mj-text>
                            <mj-text>
                                <ul>

                                  <li>Lorem ipsum</li>
                                </ul>
                            </mj-text>
                        </mj-column>
                    </mj-section>
                </mj-body>
            </mjml>

            BLADE, $blade);
    }

    #[Test]
    #[DataProvider('contents')]
    public function it_writes_contents(string $mjml, string $blade): void
    {
        $this->assertSame("<mjml>\n{$blade}\n</mjml>\n", $this->convert("<mjml>{$mjml}</mjml>"));
    }

    #[Test]
    public function it_adds_the_prefix_when_the_tags_of_mjml_are_turned_off(): void
    {
        Config::set('mjml.tags', false);

        $blade = $this->convert('<mjml><mj-body><mj-raw><p>Hello John</p></mj-raw><br></mj-body></mjml>');

        $this->assertSame(<<<'BLADE'
            <x-mjml>
                <x-mj-body>
                    <x-mj-raw><p>Hello John</p></x-mj-raw>
                    <br />
                </x-mj-body>
            </x-mjml>

            BLADE, $blade);
    }

    #[Test]
    #[DataProvider('quotes')]
    public function it_keeps_the_value_of_an_attribute(string $written, string $alt): void
    {
        $blade = $this->convert("<mjml><mj-body><mj-section><mj-column><mj-image alt={$written} /></mj-column></mj-section></mj-body></mjml>");

        $this->assertStringContainsString("<img alt=\"{$alt}\"", $this->html($blade));
    }

    #[Test]
    public function it_leaves_out_attributes_blade_would_run_as_code(): void
    {
        $this->assertSame("<mjml lang=\"en\" />\n", $this->convert('<mjml :dir="phpinfo()" @class="[]" bind:owa="1" lang="en" />'));
    }

    #[Test]
    public function it_needs_an_email(): void
    {
        $this->expectException(InvalidMjml::class);

        $this->convert('<mj-section></mj-section>');
    }

    #[Test]
    #[DataProvider('names')]
    public function it_knows_which_attributes_blade_can_read(string $name, bool $isAccepted): void
    {
        $this->assertSame($isAccepted, Writer::accepts($name));
        $this->assertSame(! $isAccepted, Writer::rejects($name));
    }

    /**
     * Fixtures of all components, by their path.
     *
     * @return array<string, array{string}>
     */
    public static function components(): array
    {
        $files = glob(self::ROOT.'/src/Components/*/Tests/Fixtures/*.mjml') ?: [];

        return Collection::make($files)
            ->map(fn (string $path): string => Str::after($path, self::ROOT.'/'))
            ->mapWithKeys(fn (string $fixture): array => [$fixture => [$fixture]])
            ->all();
    }

    /**
     * Contents of an email, and how they are written.
     *
     * @return array<string, array{string, string}>
     */
    public static function contents(): array
    {
        return [
            'comment with a component' => ['<!-- <mj-text>Hi</mj-text> -->', '    {{-- <mj-text>Hi</mj-text> --}}'],
            'comment with the end of one in blade' => ['<!-- <mj-text /> --}} -->', '    {{-- <mj-text /> -- }} --}}'],
            'comment with a component and a block of blade' => [
                '<!-- <mj-text /> @verbatim @endphp -->',
                '    {{-- <mj-text /> @ verbatim @ endphp --}}',
            ],
            'comment with a variable' => ['<!-- {{ name }} -->', '    <!-- {{ $name }} -->'],
            'variable in html' => ['<mj-text>Hi {{ name }}</mj-text>', '    <mj-text>Hi {{ $name }}</mj-text>'],
            'variable in an attribute' => ['<mj-image src="{{ url }}" />', '    <mj-image src="{{ $url }}" />'],
            'variable in an attribute with quotes' => [
                '<mj-image alt=\'"{{ order.name }}"\' />',
                '    <mj-image alt="&quot;{{ data_get($order, \'name\') }}&quot;" />',
            ],
            'variable in an attribute of html' => ['<img src="{{ url }}">', '    <img src="{{ $url }}" />'],
            'variable outside of components' => ['{{ name }}<br>', "    {{ \$name }}\n    <br />"],
            'variable next to a component in html' => [
                '<mj-text>{{ name }} <mj-raw /></mj-text>',
                "    <mj-text>{{ \$name }} {!! '<' !!}mj-raw /></mj-text>",
            ],
            'placeholder in html' => ['<mj-text>{{#if vip}}</mj-text>', '    <mj-text>@{{#if vip}}</mj-text>'],
            'placeholder in an attribute' => ['<mj-image src="{{#if vip}}" />', '    <mj-image src="&#123;{#if vip}}" />'],
            'code in the name of a tag' => ['<p{{#if}}>Hi</p{{#if}}>', '    <p@{{#if}}>Hi</p@{{#if}}>'],
            'component in html' => ['<mj-text>Hi <mj-raw>John</mj-raw></mj-text>', <<<'BLADE'
                    <mj-text>
                        @verbatim
                            Hi <mj-raw>John</mj-raw>
                        @endverbatim
                    </mj-text>
                BLADE],
            'component in html with php' => [
                '<mj-text><?php <mj-raw /></mj-text>',
                "    <mj-text>{!! '<' !!}?php {!! '<' !!}mj-raw /></mj-text>",
            ],
            'component in html with the end of a block' => [
                '<mj-text>@endverbatim <mj-raw /></mj-text>',
                "    <mj-text>{!! '@' !!}endverbatim {!! '<' !!}mj-raw /></mj-text>",
            ],
            'preformatted html' => ["<mj-text>\n  <pre>\n John\r\n  Doe</pre></mj-text>", <<<'BLADE'
                    <mj-text>
                        <pre>
                 John
                  Doe</pre>
                    </mj-text>
                BLADE],
            'text without a tag' => ['Hi<br>', "    Hi\n    <br />"],
            'html without contents' => ['<p></p>', '    <p></p>'],
            'component that is unknown' => ['<mj-chart><mj-bar value="1"></mj-bar></mj-chart>', <<<'BLADE'
                    <mj-chart>
                        <mj-bar value="1" />
                    </mj-chart>
                BLADE],
        ];
    }

    /**
     * Values as written and as an email has them.
     *
     * @return array<string, array{string, string}>
     */
    public static function quotes(): array
    {
        return [
            'none' => ['John', 'John'],
            'single' => ["'John \"Freddie\" Doe'", 'John &quot;Freddie&quot; Doe'],
            'double' => ['"John\'s"', 'John&#039;s'],
            'both' => ['"John\'s &quot;shop&quot;"', 'John&#039;s &quot;shop&quot;'],
            'both without quotes around' => ['John\'s"shop"', 'John&#039;s&quot;shop&quot;'],
            'entities' => ['"John &amp; Jane"', 'John &amp; Jane'],
            'backslashes' => ['"C:\\\\John\\"', 'C:\\\\John\\'],
            'backslash before a quote' => ['"John\\\'s"', 'John\\&#039;s'],
        ];
    }

    /**
     * Names of attributes, and whether Blade can read them.
     *
     * @return array<string, array{string, bool}>
     */
    public static function names(): array
    {
        return [
            'words' => ['background-color', true],
            'number' => ['1', true],
            'quote' => ['color"', false],
            'bound' => [':color', false],
            'bound the long way' => ['bind:color', false],
            'directive' => ['@class', false],
            'placeholder' => ['{{', false],
        ];
    }

    /**
     * Convert MJML to Blade.
     */
    private function convert(string $mjml): string
    {
        $syntax = new Variables;
        $script = Script::read($mjml, $syntax);

        return Writer::write(Translator::translate(Parser::script($script), $script, $syntax));
    }

    /**
     * Contents of a fixture.
     */
    private function fixture(string $path): string
    {
        return (string) file_get_contents(self::ROOT."/{$path}");
    }
}
