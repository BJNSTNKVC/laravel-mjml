<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Accordion\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class AccordionTest extends TestCase
{
    use ComparesWithMjml;

    /**
     * Addresses of MJML's icons, with those of the package.
     */
    private const array ICONS = [
        'https://i.imgur.com/bIXv1bk.png' => 'http://localhost/vendor/mjml/accordion/plus.png',
        'https://i.imgur.com/w4uTygT.png' => 'http://localhost/vendor/mjml/accordion/minus.png',
    ];

    #[Test]
    public function it_puts_its_elements_in_a_table(): void
    {
        $this->assertMatchesRegularExpression(
            '~<table cellpadding="0" cellspacing="0" class="mj-accordion" style="width:100%;border-collapse:collapse;border:2px solid black;border-bottom:none;font-family:Ubuntu, Helvetica, Arial, sans-serif;">\s*<tbody>\s*<tr class="first">.*<tr class="last">~s',
            $this->email('<x-mj-accordion><x-mj-accordion-element css-class="first" /><x-mj-accordion-element css-class="last" /></x-mj-accordion>'),
        );
    }

    #[Test]
    public function it_puts_itself_in_a_cell_of_the_column(): void
    {
        $html = $this->email('<x-mj-accordion align="right" container-background-color="#fff" css-class="questions" padding="5px" />');

        $this->assertMatchesRegularExpression(
            '~<td\s+align="right"\s+class="questions"\s+style="background:#ffffff;font-size:0px;padding:5px;word-break:break-word;">~',
            $html,
        );
    }

    #[Test]
    #[DataProvider('shared')]
    public function it_passes_an_attribute_on_to_its_elements(string $attribute, string $value, string $markup): void
    {
        $this->assertStringNotContainsString($markup, $this->email($this->accordion()));
        $this->assertStringContainsString($markup, $this->email($this->accordion("{$attribute}=\"{$value}\"")));
    }

    #[Test]
    #[DataProvider('shared')]
    public function it_lets_an_element_set_its_own_attribute(string $attribute, string $value, string $markup): void
    {
        $html = $this->email($this->accordion("{$attribute}=\"other\"", "{$attribute}=\"{$value}\""));

        $this->assertStringContainsString($markup, $html);
    }

    #[Test]
    public function it_loads_its_font(): void
    {
        $this->assertStringContainsString(
            'https://fonts.googleapis.com/css?family=Lato',
            $this->email($this->accordion('font-family="Lato, Arial"')),
        );
    }

    #[Test]
    public function it_has_icons_of_its_own(): void
    {
        $html = $this->email($this->accordion());

        $this->assertStringContainsString('<img alt="+" class="mj-accordion-more" src="http://localhost/vendor/mjml/accordion/plus.png" ', $html);
        $this->assertStringContainsString('<img alt="-" class="mj-accordion-less" src="http://localhost/vendor/mjml/accordion/minus.png" ', $html);
    }

    #[Test]
    public function it_adds_its_styles_to_the_head_once(): void
    {
        $html = $this->email($this->accordion().$this->accordion());

        $this->assertSame(1, Str::substrCount($html, '@goodbye { @gmail }'));
        $this->assertStringNotContainsString('@goodbye', $this->email('<x-mj-text>Lorem ipsum</x-mj-text>'));
    }

    #[Test]
    #[DataProvider('fixtures')]
    public function it_matches_the_official_output(string $fixture): void
    {
        $path = __DIR__."/../Fixtures/{$fixture}";
        $official = (string) file_get_contents("{$path}.html");

        $this->assertSameMarkup(
            Str::swap(self::ICONS, $official),
            $this->html((string) file_get_contents("{$path}.mjml")),
        );
    }

    #[Test]
    public function it_leaves_out_text_and_tags(): void
    {
        $this->assertSame(
            $this->email('<x-mj-accordion />'),
            $this->email('<x-mj-accordion>Lorem ipsum <p>dolor sit amet</p></x-mj-accordion>'),
        );
    }

    #[Test]
    public function it_leaves_out_unknown_attributes(): void
    {
        $this->assertSame(
            $this->email('<x-mj-accordion />'),
            $this->email('<x-mj-accordion class="custom" color="#ff0000" id="questions" />'),
        );
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_renders_elements_written_with_blade(string $contents, int $count): void
    {
        $html = $this->email("<x-mj-accordion>{$contents}</x-mj-accordion>");

        $this->assertSame($count, Str::substrCount($html, 'class="element"'));
        $this->assertStringNotContainsString('mj-placeholder', $html);
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $attributes = [
            'align', 'border', 'container-background-color', 'css-class', 'font-family', 'icon-align', 'icon-height',
            'icon-unwrapped-alt', 'icon-unwrapped-url', 'icon-width', 'icon-wrapped-alt', 'icon-wrapped-url',
            'padding', 'padding-bottom', 'padding-left', 'padding-right', 'padding-top',
        ];

        $bound = Collection::make($attributes)
            ->map(fn (string $attribute): string => ":{$attribute}=\"\$value\"")
            ->implode(' ');

        $html = $this->email($this->accordion($bound), ['value' => '"><![endif]--><script>']);

        $this->assertStringContainsString('&quot;&gt;&lt;![endif]--&gt;&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('"><![endif]--><', $html);
    }

    /**
     * Attributes for the elements, with the markup they give them.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function shared(): array
    {
        return [
            'border' => ['border', '1px solid #ff0000', 'style="width:100%;border-bottom:1px solid #ff0000;"'],
            'font family' => ['font-family', 'Arial, sans-serif', 'font-size:13px;font-family:Arial, sans-serif;padding:16px;'],
            'icon alignment' => ['icon-align', 'top', 'style="padding:16px;vertical-align:top;"'],
            'icon height' => ['icon-height', '20px', 'style="display:none;width:32px;height:20px;"'],
            'icon position' => ['icon-position', 'left', "<![endif]-->\n<td style=\"width:100%;"],
            'closing icon text' => ['icon-unwrapped-alt', 'Close', '<img alt="Close" class="mj-accordion-less" '],
            'closing icon' => ['icon-unwrapped-url', '/close.png', 'class="mj-accordion-less" src="/close.png"'],
            'icon width' => ['icon-width', '20px', 'style="display:none;width:20px;height:32px;"'],
            'opening icon text' => ['icon-wrapped-alt', 'Open', '<img alt="Open" class="mj-accordion-more" '],
            'opening icon' => ['icon-wrapped-url', '/open.png', 'class="mj-accordion-more" src="/open.png"'],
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
            'no attributes' => ['defaults'],
            'every attribute' => ['attributes'],
            'elements without a title or text' => ['missing'],
            'attributes set in the head and passed on' => ['inherited'],
            'empty attributes' => ['empty'],
            'tags, entities, comments and raw contents' => ['contents'],
        ];
    }

    /**
     * Contents of the component and the number of elements rendered.
     *
     * @return array<string, array{string, int}>
     */
    public static function templates(): array
    {
        $element = '<x-mj-accordion-element css-class="element" />';

        return [
            'in a loop' => ["@foreach([1, 2, 3] as \$item) {$element} @endforeach", 3],
            'behind a condition' => ["@if(false) {$element} @else {$element} @endif", 1],
            'in a tag' => ["<div>{$element}</div>", 1],
            'in a Blade comment' => ["{{-- {$element} --}}", 0],
        ];
    }

    /**
     * Markup of an accordion with one element.
     */
    private function accordion(string $attributes = '', string $element = ''): string
    {
        return <<<BLADE
            <x-mj-accordion {$attributes}>
                <x-mj-accordion-element {$element}>
                    <x-mj-accordion-title>Lorem ipsum</x-mj-accordion-title>
                    <x-mj-accordion-text>Dolor sit amet</x-mj-accordion-text>
                </x-mj-accordion-element>
            </x-mj-accordion>
            BLADE;
    }

    /**
     * Render an email with the given contents in a column.
     *
     * @param  array<string, mixed>  $data
     */
    private function email(string $contents, array $data = []): string
    {
        return $this->html("<x-mjml><x-mj-body><x-mj-section><x-mj-column>{$contents}</x-mj-column></x-mj-section></x-mj-body></x-mjml>", $data);
    }
}
