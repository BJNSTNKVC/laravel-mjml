<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Accordion\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class AccordionElementTest extends TestCase
{
    #[Test]
    public function it_puts_a_checkbox_before_its_contents(): void
    {
        $this->assertMatchesRegularExpression(
            '~<tr>\s*<td style="padding:0px;">\s*<label class="mj-accordion-element" style="font-size:13px;">\s*<!--\[if !mso \| IE]><!-->\s*<input class="mj-accordion-checkbox" style="display:none;" type="checkbox">\s*<!--<!\[endif]-->\s*<div>~',
            $this->email('<x-mj-accordion-element />'),
        );
    }

    #[Test]
    public function it_styles_itself(): void
    {
        $html = $this->email('<x-mj-accordion-element background-color="#f00" css-class="question" font-family="Arial, sans-serif" />');

        $this->assertMatchesRegularExpression(
            '~<tr class="question">\s*<td style="padding:0px;background-color:#ff0000;">\s*<label class="mj-accordion-element" style="font-size:13px;font-family:Arial, sans-serif;">~',
            $html,
        );
    }

    #[Test]
    #[DataProvider('fonts')]
    public function it_passes_a_font_on_to_its_contents(string $accordion, string $element, string $expected): void
    {
        $html = $this->email(
            "<x-mj-accordion-element font-family=\"{$element}\"><x-mj-accordion-title>Lorem ipsum</x-mj-accordion-title></x-mj-accordion-element>",
            attributes: "font-family=\"{$accordion}\"",
        );

        $this->assertStringContainsString("font-size:13px;{$expected}padding:16px;\">", $html);
        $this->assertStringContainsString("font-size:13px;{$expected}line-height:1;padding:16px;\">", $html);
    }

    #[Test]
    #[DataProvider('contents')]
    public function it_adds_an_empty_title_and_text_when_they_are_missing(string $contents): void
    {
        $html = $this->email("<x-mj-accordion-element>{$contents}</x-mj-accordion-element>");

        $this->assertSame(1, Str::substrCount($html, '<div class="mj-accordion-title">'));
        $this->assertSame(1, Str::substrCount($html, '<div class="mj-accordion-content">'));
        $this->assertLessThan(Str::position($html, '<div class="mj-accordion-content">'), Str::position($html, '<div class="mj-accordion-title">'));
    }

    #[Test]
    public function it_leaves_out_text_and_tags(): void
    {
        $this->assertSame(
            $this->email('<x-mj-accordion-element />'),
            $this->email('<x-mj-accordion-element>Lorem ipsum <p>dolor sit amet</p></x-mj-accordion-element>'),
        );
    }

    #[Test]
    public function it_leaves_out_unknown_attributes(): void
    {
        $this->assertSame(
            $this->email('<x-mj-accordion-element />'),
            $this->email('<x-mj-accordion-element class="custom" color="#ff0000" id="question" />'),
        );
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $attributes = [
            'background-color', 'border', 'css-class', 'font-family', 'icon-align', 'icon-height',
            'icon-unwrapped-alt', 'icon-unwrapped-url', 'icon-width', 'icon-wrapped-alt', 'icon-wrapped-url',
        ];

        $bound = Collection::make($attributes)
            ->map(fn (string $attribute): string => ":{$attribute}=\"\$value\"")
            ->implode(' ');

        $html = $this->email("<x-mj-accordion-element {$bound} />", ['value' => '"><![endif]--><script>']);

        $this->assertStringContainsString('&quot;&gt;&lt;![endif]--&gt;&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('"><![endif]--><', $html);
    }

    /**
     * Fonts of the accordion and element, with the expected style.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function fonts(): array
    {
        return [
            'of the element' => ['Georgia, serif', 'Arial, sans-serif', 'font-family:Arial, sans-serif;'],
            'of the accordion' => ['Georgia, serif', '', 'font-family:Georgia, serif;'],
            'none' => ['', '', ''],
        ];
    }

    /**
     * Contents of an element.
     *
     * @return array<string, array{string}>
     */
    public static function contents(): array
    {
        $title = '<x-mj-accordion-title>Lorem ipsum</x-mj-accordion-title>';
        $text = '<x-mj-accordion-text>Dolor sit amet</x-mj-accordion-text>';

        return [
            'none' => [''],
            'title' => [$title],
            'text' => [$text],
            'both' => ["{$title}{$text}"],
        ];
    }

    /**
     * Render an email with the given elements.
     *
     * @param  array<string, mixed>  $data
     */
    private function email(string $contents, array $data = [], string $attributes = ''): string
    {
        return $this->html("<x-mjml><x-mj-body><x-mj-section><x-mj-column><x-mj-accordion {$attributes}>{$contents}</x-mj-accordion></x-mj-column></x-mj-section></x-mj-body></x-mjml>", $data);
    }
}
