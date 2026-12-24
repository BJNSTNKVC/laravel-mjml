<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Style\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class StyleTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_puts_css_in_the_head(): void
    {
        $html = $this->email('<x-mj-style>.name { color: #e63946; }</x-mj-style>');

        $this->assertMatchesRegularExpression('~<style type="text/css">\s*\.name { color: #e63946; }\s*</style>\s*</head>~', $html);
        $this->assertStringContainsString('<b class="name">John Doe</b>', $html);
    }

    #[Test]
    public function it_puts_the_css_of_several_components_in_one_style_tag(): void
    {
        $html = $this->email('<x-mj-style>.one { margin: 0; }</x-mj-style><x-mj-raw><meta name="x"></x-mj-raw><x-mj-style>.two { margin: 0; }</x-mj-style>');

        $this->assertMatchesRegularExpression('~<style type="text/css">\s*\.one { margin: 0; }\s*\.two { margin: 0; }\s*</style>\s*<meta name="x">\s*</head>~', $html);
    }

    #[Test]
    #[DataProvider('blank')]
    public function it_leaves_the_email_as_it_is_without_css(string $head): void
    {
        $this->assertSame($this->email(''), $this->email($head));
    }

    #[Test]
    #[DataProvider('inline')]
    public function it_puts_css_on_the_elements_it_matches(string $attribute): void
    {
        $html = $this->email("<x-mj-style {$attribute}>.name { color: #e63946; }</x-mj-style>");

        $this->assertStringContainsString('<b class="name" style="color:#e63946;">John Doe</b>', $html);
        $this->assertStringNotContainsString('.name {', $html);
    }

    #[Test]
    public function it_applies_the_other_rules_when_a_selector_has_a_mistake(): void
    {
        $css = 'v|rect { color: blue; } b:not(svg|b), .name { color: #e63946; }';

        $this->assertStringContainsString(
            '<b class="name" style="color:#e63946;">John Doe</b>',
            $this->email("<x-mj-style inline=\"inline\">{$css}</x-mj-style>"),
        );
    }

    #[Test]
    #[DataProvider('elsewhere')]
    public function it_only_puts_css_on_elements_when_asked_to(string $attribute): void
    {
        $this->assertSame(
            $this->email('<x-mj-style>.name { color: #e63946; }</x-mj-style>'),
            $this->email("<x-mj-style {$attribute}>.name { color: #e63946; }</x-mj-style>"),
        );
    }

    #[Test]
    public function it_overrides_the_attributes_of_a_component_when_important(): void
    {
        $this->assertStringContainsString(
            'text-align:left;color:#e63946;">Hello',
            $this->email('<x-mj-style inline="inline">.intro div { color: #e63946 !important; line-height: 2; }</x-mj-style>'),
        );
    }

    #[Test]
    public function it_loads_a_font_that_only_inline_css_uses(): void
    {
        $css = '.name { font-family: "Open Sans", Arial, sans-serif; }';

        $this->assertStringContainsString('family=Open+Sans', $this->email("<x-mj-style inline=\"inline\">{$css}</x-mj-style>"));
        $this->assertStringNotContainsString('family=Open+Sans', $this->email("<x-mj-style>{$css}</x-mj-style>"));
    }

    #[Test]
    public function it_keeps_the_spaces_of_text_that_inline_css_preserves(): void
    {
        $this->assertStringContainsString(
            '<p class="code" style="white-space: pre;">a   b</p>',
            $this->email('<x-mj-style inline="inline">.code { white-space: pre; }</x-mj-style>', '<p class="code">a   b</p>'),
        );
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_uses_the_css_blade_rendered(string $head, string $expected): void
    {
        $this->assertStringContainsString($expected, $this->email($head, data: ['color' => '#e63946', 'font' => "'Open Sans'"]));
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
        $styles = '<x-mj-style>.name { margin: 0; }</x-mj-style><x-mj-style inline="inline">.name { margin: 0; }</x-mj-style>';
        $html = $this->html(<<<BLADE
            <x-mjml>
                {$styles}
                <x-mj-head><x-mj-attributes>{$styles}</x-mj-attributes></x-mj-head>
                <x-mj-head>{$styles}</x-mj-head>
                <x-mj-body>{$styles}<x-mj-raw><b class="name"></b></x-mj-raw></x-mj-body>
            </x-mjml>
            BLADE);

        $this->assertStringContainsString('<b class="name"></b>', $html);
        $this->assertStringNotContainsString('.name', $html);
    }

    #[Test]
    public function it_leaves_out_attributes_mjml_does_not_have(): void
    {
        $this->assertSame(
            $this->email('<x-mj-style>.name { margin: 0; }</x-mj-style>'),
            $this->email('<x-mj-style class="custom" media="print">.name { margin: 0; }</x-mj-style>'),
        );
    }

    #[Test]
    public function it_is_allowed_in_the_head(): void
    {
        Config::set('mjml.validation', 'strict');

        $this->assertStringContainsString('style="margin:0;"', $this->email('<x-mj-style inline="inline">.name { margin: 0; }</x-mj-style>'));
    }

    /**
     * Heads without any CSS.
     *
     * @return array<string, array{string}>
     */
    public static function blank(): array
    {
        return [
            'no contents' => ['<x-mj-style />'],
            'only spaces' => ["<x-mj-style>  \n  </x-mj-style>"],
            'a condition that is not met' => ['<x-mj-style>@if(false) a { color: red; } @endif</x-mj-style>'],
            'no contents to put on elements' => ['<x-mj-style inline="inline" />'],
            'nothing that matches' => ['<x-mj-style inline="inline">.missing { color: red; }</x-mj-style>'],
        ];
    }

    /**
     * Attributes that put the CSS on elements.
     *
     * @return array<string, array{string}>
     */
    public static function inline(): array
    {
        return [
            'as in MJML' => ['inline="inline"'],
            'without a value' => ['inline'],
            'bound' => [':inline="true"'],
        ];
    }

    /**
     * Attributes that keep the CSS in the head.
     *
     * @return array<string, array{string}>
     */
    public static function elsewhere(): array
    {
        return [
            'another value' => ['inline="yes"'],
            'empty' => ['inline=""'],
            'bound' => [':inline="false"'],
        ];
    }

    /**
     * Heads written with Blade and part of the email they give.
     *
     * @return array<string, array{string, string}>
     */
    public static function templates(): array
    {
        return [
            'echoed' => ['<x-mj-style>.name { color: {{ $color }}; }</x-mj-style>', '.name { color: #e63946; }'],
            'echoed on an element' => ['<x-mj-style inline="inline">.name { color: {{ $color }}; }</x-mj-style>', 'style="color:#e63946;"'],
            'echoed without escaping' => ['<x-mj-style>.name { font-family: {!! $font !!}; }</x-mj-style>', ".name { font-family: 'Open Sans'; }"],
            'behind a condition' => ['<x-mj-style>@if(true) .name { margin: 0; } @else .name { margin: 1px; } @endif</x-mj-style>', '.name { margin: 0; }'],
            'media query' => ['<x-mj-style>@media (max-width: 480px) { .name { margin: 0; } }</x-mj-style>', '@media (max-width: 480px) { .name { margin: 0; } }'],
            'font' => ['<x-mj-style>@font-face { font-family: Raleway; }</x-mj-style>', '@font-face { font-family: Raleway; }'],
            'import' => ['<x-mj-style>@import url(https://example.com/font.css);</x-mj-style>', '@import url(https://example.com/font.css);'],
            'child selector' => ['<x-mj-style>.intro > div { margin: 0; }</x-mj-style>', '.intro > div { margin: 0; }'],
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
            'in the head' => ['head'],
            'on elements' => ['inline'],
            'another value of the attribute' => ['other-value'],
            'more than one of both' => ['several'],
            'selectors' => ['selectors'],
            'which rule counts' => ['precedence'],
            'variables' => ['variables'],
            'attributes of tables and images' => ['tables'],
            'CSS that is not put on elements' => ['ignored'],
            'font' => ['font'],
            'no contents to put on elements' => ['no-css'],
        ];
    }

    /**
     * Render an email with the given head.
     *
     * @param  array<string, mixed>  $data
     */
    private function email(string $head, string $contents = 'Hello <b class="name">John Doe</b>', array $data = []): string
    {
        return $this->html(<<<BLADE
            <x-mjml>
                <x-mj-head>{$head}</x-mj-head>
                <x-mj-body><x-mj-section><x-mj-column><x-mj-text css-class="intro">{$contents}</x-mj-text></x-mj-column></x-mj-section></x-mj-body>
            </x-mjml>
            BLADE, $data);
    }
}
