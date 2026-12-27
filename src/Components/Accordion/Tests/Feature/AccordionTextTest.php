<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Accordion\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class AccordionTextTest extends TestCase
{
    #[Test]
    public function it_renders_a_text(): void
    {
        $this->assertMatchesRegularExpression(
            '~<div class="mj-accordion-content">\s*<table cellpadding="0" cellspacing="0" style="width:100%;border-bottom:2px solid black;">\s*<tbody>\s*<tr>\s*<td style="font-size:13px;font-family:Ubuntu, Helvetica, Arial, sans-serif;line-height:1;padding:16px;">\s*Hello John Doe\s*</td>~',
            $this->email('<x-mj-accordion-text>Hello John Doe</x-mj-accordion-text>'),
        );
    }

    #[Test]
    public function it_keeps_the_contents_blade_rendered(): void
    {
        $html = $this->email('<x-mj-accordion-text><b>Hello</b> {{ $name }}</x-mj-accordion-text>', ['name' => '<i>John Doe</i>']);

        $this->assertMatchesRegularExpression('~>\s*<b>Hello</b> &lt;i&gt;John Doe&lt;/i&gt;\s*</td>~', $html);
    }

    #[Test]
    #[DataProvider('styles')]
    public function it_styles_the_cell(string $attribute, string $value, string $style): void
    {
        $styles = Str::match('~<td class="cell" style="([^"]*)"~', $this->email("<x-mj-accordion-text css-class=\"cell\" {$attribute}=\"{$value}\">Lorem ipsum</x-mj-accordion-text>"));

        $this->assertStringContainsString($style, $styles);
    }

    #[Test]
    #[DataProvider('heads')]
    public function it_takes_its_font_from_the_head(string $attributes): void
    {
        $html = $this->html(<<<BLADE
            <x-mjml>
                <x-mj-head><x-mj-attributes>{$attributes}</x-mj-attributes></x-mj-head>
                <x-mj-body><x-mj-section><x-mj-column><x-mj-accordion><x-mj-accordion-element font-family="Arial">
                    <x-mj-accordion-text css-class="cell" mj-class="serif">Lorem ipsum</x-mj-accordion-text>
                </x-mj-accordion-element></x-mj-accordion></x-mj-column></x-mj-section></x-mj-body>
            </x-mjml>
            BLADE);

        $this->assertMatchesRegularExpression('~<td class="cell" style="[^"]*font-family:Georgia;~', $html);
    }

    #[Test]
    public function it_leaves_out_unknown_attributes(): void
    {
        $this->assertSame(
            $this->email('<x-mj-accordion-text>Lorem ipsum</x-mj-accordion-text>'),
            $this->email('<x-mj-accordion-text class="custom" id="text" vertical-align="top">Lorem ipsum</x-mj-accordion-text>'),
        );
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $attributes = [
            'background-color', 'border', 'color', 'css-class', 'font-family', 'font-size', 'font-weight',
            'letter-spacing', 'line-height', 'padding', 'padding-bottom', 'padding-left', 'padding-right',
            'padding-top',
        ];

        $bound = Collection::make($attributes)
            ->map(fn (string $attribute): string => ":{$attribute}=\"\$value\"")
            ->implode(' ');

        $html = $this->email("<x-mj-accordion-text {$bound}>Lorem ipsum</x-mj-accordion-text>", ['value' => '"><![endif]--><script>']);

        $this->assertStringContainsString('&quot;&gt;&lt;![endif]--&gt;&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('"><![endif]--><', $html);
    }

    /**
     * Attributes of the text, with the style they give it.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function styles(): array
    {
        return [
            'background color' => ['background-color', '#f00', 'background:#ff0000;'],
            'color' => ['color', '#f00', ';color:#ff0000;'],
            'font family' => ['font-family', 'Arial, sans-serif', ';font-family:Arial, sans-serif;'],
            'font size' => ['font-size', '20px', 'font-size:20px;'],
            'font weight' => ['font-weight', '700', ';font-weight:700;'],
            'letter spacing' => ['letter-spacing', '-0.5px', ';letter-spacing:-0.5px;'],
            'line height' => ['line-height', '1.5', ';line-height:1.5;'],
            'padding' => ['padding', '5px', ';padding:5px;'],
            'bottom padding' => ['padding-bottom', '5px', ';padding:16px;padding-bottom:5px;'],
            'left padding' => ['padding-left', '5px', ';padding:16px;padding-left:5px;'],
            'right padding' => ['padding-right', '5px', ';padding:16px;padding-right:5px;'],
            'top padding' => ['padding-top', '5px', ';padding:16px;padding-top:5px;'],
        ];
    }

    /**
     * Ways to set the font of the text in the head.
     *
     * @return array<string, array{string}>
     */
    public static function heads(): array
    {
        return [
            'for the tag' => ['<x-mj-accordion-text font-family="Georgia" />'],
            'for a class' => ['<x-mj-class font-family="Georgia" name="serif" />'],
        ];
    }

    /**
     * Render an email with the given contents in an element.
     *
     * @param  array<string, mixed>  $data
     */
    private function email(string $contents, array $data = []): string
    {
        return $this->html("<x-mjml><x-mj-body><x-mj-section><x-mj-column><x-mj-accordion><x-mj-accordion-element>{$contents}</x-mj-accordion-element></x-mj-accordion></x-mj-column></x-mj-section></x-mj-body></x-mjml>", $data);
    }
}
