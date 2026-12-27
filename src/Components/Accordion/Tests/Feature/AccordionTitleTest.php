<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Accordion\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class AccordionTitleTest extends TestCase
{
    #[Test]
    public function it_renders_a_title(): void
    {
        $this->assertMatchesRegularExpression(
            '~<div class="mj-accordion-title">\s*<table cellpadding="0" cellspacing="0" style="width:100%;border-bottom:2px solid black;">\s*<tbody>\s*<tr>\s*<td style="width:100%;font-size:13px;font-family:Ubuntu, Helvetica, Arial, sans-serif;padding:16px;">\s*Hello John Doe\s*</td>\s*<!--\[if !mso \| IE]><!-->\s*<td class="mj-accordion-ico" ~',
            $this->email('<x-mj-accordion-title>Hello John Doe</x-mj-accordion-title>'),
        );
    }

    #[Test]
    public function it_keeps_the_contents_blade_rendered(): void
    {
        $html = $this->email('<x-mj-accordion-title><b>Hello</b> {{ $name }}</x-mj-accordion-title>', ['name' => '<i>John Doe</i>']);

        $this->assertMatchesRegularExpression('~>\s*<b>Hello</b> &lt;i&gt;John Doe&lt;/i&gt;\s*</td>~', $html);
    }

    #[Test]
    #[DataProvider('styles')]
    public function it_styles_the_cell(string $attribute, string $value, string $style): void
    {
        $styles = Str::match('~<td class="cell" style="([^"]*)"~', $this->email("<x-mj-accordion-title css-class=\"cell\" {$attribute}=\"{$value}\">Lorem ipsum</x-mj-accordion-title>"));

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
                    <x-mj-accordion-title css-class="cell" mj-class="serif">Lorem ipsum</x-mj-accordion-title>
                </x-mj-accordion-element></x-mj-accordion></x-mj-column></x-mj-section></x-mj-body>
            </x-mjml>
            BLADE);

        $this->assertMatchesRegularExpression('~<td class="cell" style="[^"]*font-family:Georgia;~', $html);
    }

    #[Test]
    public function it_gives_its_icon_the_same_background(): void
    {
        $this->assertStringContainsString(
            '<td class="mj-accordion-ico" style="padding:16px;background:#ff0000;vertical-align:middle;">',
            $this->email('<x-mj-accordion-title background-color="#f00">Lorem ipsum</x-mj-accordion-title>'),
        );
    }

    #[Test]
    public function it_leaves_out_unknown_attributes(): void
    {
        $this->assertSame(
            $this->email('<x-mj-accordion-title>Lorem ipsum</x-mj-accordion-title>'),
            $this->email('<x-mj-accordion-title class="custom" id="title" vertical-align="top">Lorem ipsum</x-mj-accordion-title>'),
        );
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $attributes = [
            'background-color', 'border', 'color', 'css-class', 'font-family', 'font-size', 'font-weight', 'icon-align',
            'icon-height', 'icon-unwrapped-alt', 'icon-unwrapped-url', 'icon-width', 'icon-wrapped-alt',
            'icon-wrapped-url', 'padding', 'padding-bottom', 'padding-left', 'padding-right', 'padding-top',
        ];

        $bound = Collection::make($attributes)
            ->map(fn (string $attribute): string => ":{$attribute}=\"\$value\"")
            ->implode(' ');

        $html = $this->email("<x-mj-accordion-title {$bound}>Lorem ipsum</x-mj-accordion-title>", ['value' => '"><![endif]--><script>']);

        $this->assertStringContainsString('&quot;&gt;&lt;![endif]--&gt;&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('"><![endif]--><', $html);
    }

    /**
     * Attributes of the title, with the style they give it.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function styles(): array
    {
        return [
            'background color' => ['background-color', '#f00', ';background-color:#ff0000;'],
            'color' => ['color', '#f00', ';color:#ff0000;'],
            'font family' => ['font-family', 'Arial, sans-serif', ';font-family:Arial, sans-serif;'],
            'font size' => ['font-size', '20px', 'font-size:20px;'],
            'font weight' => ['font-weight', '700', ';font-weight:700;'],
            'padding' => ['padding', '5px', ';padding:5px;'],
            'bottom padding' => ['padding-bottom', '5px', ';padding:16px;padding-bottom:5px;'],
            'left padding' => ['padding-left', '5px', ';padding:16px;padding-left:5px;'],
            'right padding' => ['padding-right', '5px', ';padding:16px;padding-right:5px;'],
            'top padding' => ['padding-top', '5px', ';padding:16px;padding-top:5px;'],
        ];
    }

    /**
     * Ways to set the font of the title in the head.
     *
     * @return array<string, array{string}>
     */
    public static function heads(): array
    {
        return [
            'for the tag' => ['<x-mj-accordion-title font-family="Georgia" />'],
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
