<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Wrapper\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class WrapperTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_renders_its_sections(): void
    {
        $html = $this->email(<<<'BLADE'
            <x-mj-wrapper css-class="card">
                <x-mj-section css-class="first" />
                <x-mj-section css-class="second" />
            </x-mj-wrapper>
            BLADE);

        $this->assertMatchesRegularExpression('~<div class="card".*<div class="first".*<div class="second"~s', $html);
    }

    #[Test]
    #[DataProvider('gaps')]
    public function it_puts_a_gap_above_every_section_but_the_first(string $contents, string $expected): void
    {
        $html = $this->email("<x-mj-wrapper gap=\"10px\">{$contents}</x-mj-wrapper>");

        $sections = Str::matchAll('~<div class="(\w+)" style="[^"]*margin-top:10px;~', $html);
        $tables = Str::matchAll('~class="(\w+)-outlook" role="presentation" style="[^"]*padding-top:10px;~', $html);

        $this->assertSame($expected, $sections->implode(', '));
        $this->assertSame($expected, $tables->implode(', '));
    }

    #[Test]
    public function it_puts_no_gap_between_wrappers(): void
    {
        $html = $this->email('<x-mj-wrapper gap="10px" /><x-mj-wrapper gap="10px" />');

        $this->assertStringNotContainsString('margin-top', $html);
        $this->assertStringNotContainsString('padding-top', $html);
    }

    #[Test]
    #[DataProvider('colors')]
    public function it_colors_its_sections_in_classic_outlook(string $attributes, int $count): void
    {
        $section = '<x-mj-section background-color="#f4f4f4" />';
        $html = $this->email("<x-mj-wrapper {$attributes}>{$section}{$section}</x-mj-wrapper>");

        $this->assertSame($count, Str::substrCount($html, 'bgcolor="#f4f4f4"'));
    }

    #[Test]
    #[DataProvider('fixtures')]
    public function it_matches_the_official_output(string $fixture): void
    {
        $this->assertMatchesMjml(__DIR__."/../Fixtures/{$fixture}.mjml");
    }

    #[Test]
    public function it_leaves_out_text_and_tags(): void
    {
        $this->assertSame(
            $this->email('<x-mj-wrapper />'),
            $this->email('<x-mj-wrapper>Lorem ipsum <p>dolor sit amet</p></x-mj-wrapper>'),
        );
    }

    #[Test]
    public function it_puts_no_row_around_components_of_the_head(): void
    {
        $this->assertSame(
            $this->email('<x-mj-wrapper />'),
            $this->email('<x-mj-wrapper><x-mj-title>Lorem ipsum</x-mj-title></x-mj-wrapper>'),
        );
    }

    #[Test]
    public function it_leaves_out_attributes_without_an_effect(): void
    {
        $this->assertSame(
            $this->email('<x-mj-wrapper />'),
            $this->email('<x-mj-wrapper class="custom" gutter="10px" id="wrapper" text-padding="10px" />'),
        );
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_renders_sections_written_with_blade(string $contents, int $count): void
    {
        $html = $this->email("<x-mj-wrapper>{$contents}</x-mj-wrapper>");

        $this->assertSame($count, Str::substrCount($html, '<div class="row"'));
        $this->assertSame($count, Str::substrCount($html, '<td class="row-outlook" width="600px"'));
        $this->assertStringNotContainsString('mj-placeholder', $html);
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $attributes = [
            'background-color', 'background-position', 'background-repeat', 'background-size', 'background-url', 'border',
            'border-bottom', 'border-left', 'border-radius', 'border-right', 'border-top', 'css-class', 'direction', 'gap',
            'padding', 'padding-bottom', 'padding-left', 'padding-right', 'padding-top', 'text-align',
        ];

        $bound = Collection::make($attributes)
            ->map(fn (string $attribute): string => ":{$attribute}=\"\$value\"")
            ->implode(' ');

        foreach (['', 'full-width="full-width"'] as $width) {
            $html = $this->html(
                "<x-mjml><x-mj-body><x-mj-wrapper {$bound} {$width}><x-mj-section /><x-mj-section :align=\"\$value\" :css-class=\"\$value\" /></x-mj-wrapper></x-mj-body></x-mjml>",
                ['value' => '"><![endif]--><script>'],
            );

            $this->assertStringContainsString('margin-top:&quot;&gt;&lt;![endif]--&gt;&lt;script&gt;', $html);
            $this->assertStringNotContainsString('<script>', $html);
            $this->assertStringNotContainsString('"><![endif]--><', $html);
        }
    }

    #[Test]
    #[DataProvider('widths')]
    public function it_sets_the_width_of_the_components_inside(string $wrapper, string $section, int $expected): void
    {
        $html = $this->html(<<<BLADE
            <x-mjml>
                <x-mj-body width="500px">
                    <x-mj-wrapper {$wrapper}>
                        <x-mj-section {$section}>
                            <x-mj-column><x-mj-image padding="0" /></x-mj-column>
                        </x-mj-section>
                    </x-mj-wrapper>
                </x-mj-body>
            </x-mjml>
            BLADE);

        $this->assertMatchesRegularExpression("~<img [^>]*width=\"{$expected}\">~", $html);
    }

    /**
     * Contents of a wrapper, and the classes of the sections with a gap.
     *
     * @return array<string, array{string, string}>
     */
    public static function gaps(): array
    {
        $first = '<x-mj-section css-class="first" />';
        $second = '<x-mj-section css-class="second" />';
        $third = '<x-mj-section css-class="third" />';

        return [
            'one section' => [$first, ''],
            'three sections' => ["{$first}{$second}{$third}", 'second, third'],
            'as wide as the screen' => ["{$first}<x-mj-section full-width=\"full-width\" />{$third}", 'third'],
            'behind a condition' => ["@if(false) {$first} @endif {$second}{$third}", 'third'],
            'after a comment' => ["<!-- Lorem ipsum -->{$first}{$second}", 'first, second'],
            'after a Blade comment' => ["{{-- Lorem ipsum --}}{$first}{$second}", 'second'],
            'after a raw component' => ["<x-mj-raw>Lorem ipsum</x-mj-raw>{$first}{$second}", 'first, second'],
        ];
    }

    /**
     * Attributes of a wrapper, and the number of colored tables.
     *
     * @return array<string, array{string, int}>
     */
    public static function colors(): array
    {
        return [
            'no gap' => ['', 2],
            'empty gap' => ['gap=""', 2],
            'gap' => ['gap="10px"', 0],
            'gap of zero' => ['gap="0"', 0],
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
            'every attribute but those of an image' => ['attributes'],
            'every attribute' => ['image'],
            'as wide as the screen' => ['full-width'],
            'as wide as the screen with an image' => ['full-width-image'],
            'gaps' => ['gaps'],
            'sections with columns' => ['sections'],
            'attributes set in the head' => ['inherited'],
            'empty attributes' => ['empty'],
            'sections, comments and text' => ['contents'],
            'in an email with a width of its own' => ['width'],
        ];
    }

    /**
     * Contents of a wrapper and the number of sections rendered.
     *
     * @return array<string, array{string, int}>
     */
    public static function templates(): array
    {
        $section = '<x-mj-section css-class="row" />';

        return [
            'in a loop' => ["@foreach([1, 2, 3] as \$item) {$section} @endforeach", 3],
            'behind a condition' => ["@if(false) {$section} @else {$section} @endif", 1],
            'in a tag' => ["<div>{$section}</div>", 1],
            'in a Blade comment' => ["{{-- {$section} --}}", 0],
        ];
    }

    /**
     * Attributes of a wrapper and its section, and the width they leave.
     *
     * @return array<string, array{string, string, int}>
     */
    public static function widths(): array
    {
        return [
            'none' => ['', '', 500],
            'padding' => ['padding="20px 30px"', '', 440],
            'padding on both' => ['padding="20px 30px"', 'padding="0 10px"', 420],
            'border' => ['border="2px solid #000000"', '', 496],
            'border on one side' => ['border-right="2px solid #000000"', '', 498],
            'as wide as the screen' => ['full-width="full-width" padding="0 30px"', '', 440],
        ];
    }

    /**
     * Render an email with the given contents.
     */
    private function email(string $contents): string
    {
        return $this->html("<x-mjml><x-mj-body>{$contents}</x-mj-body></x-mjml>");
    }
}
