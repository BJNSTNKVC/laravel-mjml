<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\HtmlAttributes\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class HtmlAttributesTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_adds_attributes_to_the_elements_a_selector_matches(): void
    {
        $html = $this->email($this->attributes('.name', 'data-id', '42'));

        $this->assertStringContainsString('Hello <b class="name" data-id="42">John Doe</b><br>', $html);
        $this->assertSame(1, Str::substrCount($html, 'data-id'));
    }

    #[Test]
    #[DataProvider('blank')]
    public function it_leaves_the_email_as_it_is_without_attributes(string $head): void
    {
        $this->assertSame($this->email(''), $this->email($head));
    }

    #[Test]
    public function it_only_adds_attributes_to_the_body(): void
    {
        $html = $this->email($this->attributes('*', 'data-id', '42').'<x-mj-raw><meta name="x"></x-mj-raw>');

        $this->assertStringContainsString('<meta name="x">', $html);
        $this->assertStringContainsString('<html lang="und" dir="auto" xmlns', $html);
        $this->assertMatchesRegularExpression('~<body[^>]* data-id="42">~', $html);
    }

    #[Test]
    public function it_leaves_the_markup_for_outlook_as_it_is(): void
    {
        $html = $this->email($this->attributes('table, td', 'data-id', '42'));

        $outlook = Str::matchAll('~<!--\[if mso \| IE]>.*?<!\[endif]-->~s', $html);

        $this->assertNotEmpty($outlook);
        $this->assertStringNotContainsString('data-id', $outlook->implode(''));
    }

    #[Test]
    public function it_leaves_the_rest_of_the_markup_as_it_is(): void
    {
        $contents = '<p class="name">1<p>2<br><img src="a.png" alt=""><span></span> &nbsp; &copy;';

        $this->assertSame(
            Str::replace('<p class="name">', '<p class="name" data-id="42">', $this->email('', $contents)),
            $this->email($this->attributes('.name', 'data-id', '42'), $contents),
        );
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_uses_the_values_blade_rendered(string $head, string $expected): void
    {
        $data = ['path' => '.intro > div > b', 'order' => ['id' => 42, 'name' => 'John & "Jane"'], 'ids' => ['data-a' => 1, 'data-b' => 2]];

        $this->assertStringContainsString($expected, $this->email("<x-mj-html-attributes>{$head}</x-mj-html-attributes>", data: $data));
    }

    #[Test]
    public function it_escapes_values(): void
    {
        $this->assertStringContainsString(
            '<b class="name" data-id="&quot;&gt;&lt;script&gt;">John Doe</b>',
            $this->email($this->attributes('.name', 'data-id', '{{ $value }}'), data: ['value' => '"><script>']),
        );
    }

    #[Test]
    public function it_loads_a_font_that_only_an_added_style_uses(): void
    {
        $this->assertStringContainsString('family=Lato', $this->email($this->attributes('.name', 'style', 'font-family: Lato')));
    }

    #[Test]
    #[DataProvider('fixtures')]
    public function it_matches_the_official_output(string $fixture): void
    {
        $this->assertMatchesMjml(__DIR__."/../Fixtures/{$fixture}.mjml");
    }

    #[Test]
    public function it_only_counts_directly_in_the_first_head(): void
    {
        $attributes = $this->attributes('.name', 'data-id', '42');
        $html = $this->html(<<<BLADE
            <x-mjml>
                {$attributes}
                <x-mj-head><x-mj-attributes>{$attributes}</x-mj-attributes></x-mj-head>
                <x-mj-head>{$attributes}</x-mj-head>
                <x-mj-body>{$attributes}<x-mj-raw><b class="name"></b></x-mj-raw></x-mj-body>
            </x-mjml>
            BLADE);

        $this->assertStringContainsString('<b class="name"></b>', $html);
        $this->assertStringNotContainsString('data-id', $html);
        $this->assertStringNotContainsString('42', $html);
    }

    #[Test]
    public function it_is_allowed_in_the_head(): void
    {
        Config::set('mjml.validation', 'strict');

        $this->assertStringContainsString('data-id="42"', $this->email($this->attributes('.name', 'data-id', '42')));
    }

    /**
     * Heads that add no attributes.
     *
     * @return array<string, array{string}>
     */
    public static function blank(): array
    {
        return [
            'no selectors' => ['<x-mj-html-attributes />'],
            'no attributes' => ['<x-mj-html-attributes><x-mj-selector path=".name" /></x-mj-html-attributes>'],
            'only text' => ['<x-mj-html-attributes>Lorem<x-mj-selector path=".name">ipsum</x-mj-selector></x-mj-html-attributes>'],
            'no path' => ['<x-mj-html-attributes><x-mj-selector><x-mj-html-attribute name="a">1</x-mj-html-attribute></x-mj-selector></x-mj-html-attributes>'],
            'empty path' => ['<x-mj-html-attributes><x-mj-selector path=" "><x-mj-html-attribute name="a">1</x-mj-html-attribute></x-mj-selector></x-mj-html-attributes>'],
            'path that is not a selector' => ['<x-mj-html-attributes><x-mj-selector path="b!!"><x-mj-html-attribute name="a">1</x-mj-html-attribute></x-mj-selector></x-mj-html-attributes>'],
            'path with an unknown namespace' => ['<x-mj-html-attributes><x-mj-selector path="v|b"><x-mj-html-attribute name="a">1</x-mj-html-attribute></x-mj-selector></x-mj-html-attributes>'],
            'path that matches nothing' => ['<x-mj-html-attributes><x-mj-selector path=".missing"><x-mj-html-attribute name="a">1</x-mj-html-attribute></x-mj-selector></x-mj-html-attributes>'],
            'no name' => ['<x-mj-html-attributes><x-mj-selector path=".name"><x-mj-html-attribute>1</x-mj-html-attribute></x-mj-selector></x-mj-html-attributes>'],
            'name a tag cannot have' => ['<x-mj-html-attributes><x-mj-selector path=".name"><x-mj-html-attribute name="a b">1</x-mj-html-attribute></x-mj-selector></x-mj-html-attributes>'],
        ];
    }

    /**
     * Selectors written with Blade and part of the email they give.
     *
     * @return array<string, array{string, string}>
     */
    public static function templates(): array
    {
        return [
            'bound path' => ['<x-mj-selector :path="$path"><x-mj-html-attribute name="data-id">42</x-mj-html-attribute></x-mj-selector>', '<b class="name" data-id="42">'],
            'echoed path' => ['<x-mj-selector path="{{ $path }}"><x-mj-html-attribute name="data-id">42</x-mj-html-attribute></x-mj-selector>', '<b class="name" data-id="42">'],
            'echoed value' => ['<x-mj-selector path=".name"><x-mj-html-attribute name="data-id">{{ $order[\'id\'] }}</x-mj-html-attribute></x-mj-selector>', '<b class="name" data-id="42">'],
            'JSON' => ['<x-mj-selector path=".name"><x-mj-html-attribute name="data-order">{{ json_encode($order) }}</x-mj-html-attribute></x-mj-selector>', 'data-order="{&quot;id&quot;:42,&quot;name&quot;:&quot;John &amp; \&quot;Jane\&quot;&quot;}"'],
            'loop' => ['<x-mj-selector path=".name">@foreach($ids as $name => $id)<x-mj-html-attribute :name="$name">{{ $id }}</x-mj-html-attribute>@endforeach</x-mj-selector>', '<b class="name" data-a="1" data-b="2">'],
        ];
    }

    /**
     * Fixtures compared with the output of MJML.
     *
     * @return array<string, array{string}>
     */
    public static function fixtures(): array
    {
        return [
            'attributes' => ['attributes'],
            'selectors' => ['selectors'],
            'values' => ['values'],
            'attributes the elements already have' => ['existing'],
            'more than one for the same element' => ['several'],
            'CSS that is put on elements' => ['style'],
            'nothing to add' => ['nothing'],
        ];
    }

    /**
     * Component that adds an attribute.
     */
    private function attributes(string $path, string $name, string $value): string
    {
        return <<<BLADE
            <x-mj-html-attributes>
                <x-mj-selector path="{$path}">
                    <x-mj-html-attribute name="{$name}">{$value}</x-mj-html-attribute>
                </x-mj-selector>
            </x-mj-html-attributes>
            BLADE;
    }

    /**
     * Render an email with the given head.
     *
     * @param  array<string, mixed>  $data
     */
    private function email(string $head, string $contents = 'Hello <b class="name">John Doe</b><br>', array $data = []): string
    {
        return $this->html(<<<BLADE
            <x-mjml>
                <x-mj-head>{$head}</x-mj-head>
                <x-mj-body><x-mj-section><x-mj-column><x-mj-text css-class="intro">{$contents}</x-mj-text></x-mj-column></x-mj-section></x-mj-body>
            </x-mjml>
            BLADE, $data);
    }
}
