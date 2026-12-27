<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Hero\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class HeroTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_renders_its_contents(): void
    {
        $html = $this->email(<<<'BLADE'
            <x-mj-hero css-class="card">
                <x-mj-text css-class="first">Hello John Doe</x-mj-text>
                <x-mj-text css-class="second">Lorem ipsum</x-mj-text>
            </x-mj-hero>
            BLADE);

        $this->assertMatchesRegularExpression(
            '~<div class="card".*<td [^>]*class="first".*Hello John Doe.*<td [^>]*class="second".*Lorem ipsum~s',
            $html,
        );
    }

    #[Test]
    public function it_gives_classic_outlook_an_image_of_its_own(): void
    {
        $html = $this->email('<x-mj-hero background-url="https://example.com/image.png" background-width="600px" background-height="400px" />');

        $this->assertMatchesRegularExpression('~<!--\[if mso \| IE]>(?:(?!<!\[endif]).)*<v:image style="border:0;height:400px;[^"]*width:600px;[^"]*" src="https://example.com/image.png"~s', $html);
    }

    #[Test]
    #[DataProvider('heights')]
    public function it_has_a_height_without_its_padding(string $attributes, ?string $expected): void
    {
        $html = $this->email("<x-mj-hero {$attributes} />");

        preg_match('~ height="([^"]*)"~', $html, $matches);

        $this->assertSame($expected, $matches[1] ?? null);
    }

    #[Test]
    #[DataProvider('ratios')]
    public function it_follows_the_ratio_of_its_image(string $attributes, int $count, string $padding): void
    {
        $html = $this->email("<x-mj-hero {$attributes} />");

        $this->assertSame($count, Str::substrCount($html, "<td style=\"width:0.01%;{$padding}mso-padding-bottom-alt:0;\"></td>"));
        $this->assertStringNotContainsString('NAN', Str::upper($html));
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
            $this->email('<x-mj-hero />'),
            $this->email('<x-mj-hero>Lorem ipsum <p>dolor sit amet</p></x-mj-hero>'),
        );
    }

    #[Test]
    public function it_puts_no_row_around_components_of_the_head(): void
    {
        $this->assertSame(
            $this->email('<x-mj-hero />'),
            $this->email('<x-mj-hero><x-mj-title>Lorem ipsum</x-mj-title></x-mj-hero>'),
        );
    }

    #[Test]
    public function it_leaves_out_unknown_attributes(): void
    {
        $this->assertSame(
            $this->email('<x-mj-hero />'),
            $this->email('<x-mj-hero background-size="contain" class="custom" id="hero" />'),
        );
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_renders_contents_written_with_blade(string $contents, int $count): void
    {
        $html = $this->email("<x-mj-hero>{$contents}</x-mj-hero>");

        $this->assertSame($count, Str::substrCount($html, 'class="row"'));
        $this->assertStringNotContainsString('mj-placeholder', $html);
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $attributes = [
            'align', 'background-color', 'background-height', 'background-position', 'background-url', 'background-width',
            'border-radius', 'css-class', 'inner-background-color', 'inner-padding', 'inner-padding-bottom',
            'inner-padding-left', 'inner-padding-right', 'inner-padding-top', 'padding', 'padding-bottom', 'padding-left',
            'padding-right', 'padding-top', 'vertical-align', 'width',
        ];

        $bound = Collection::make($attributes)
            ->map(fn (string $attribute): string => ":{$attribute}=\"\$value\"")
            ->implode(' ');

        $text = '<x-mj-text :align="$value" :container-background-color="$value" :css-class="$value" :padding="$value" />';

        foreach (['fixed-height', 'fluid-height'] as $mode) {
            $html = $this->html(
                "<x-mjml><x-mj-body><x-mj-hero {$bound} mode=\"{$mode}\">{$text}</x-mj-hero></x-mj-body></x-mjml>",
                ['value' => '"><![endif]--><script>'],
            );

            $this->assertStringContainsString('vertical-align:&quot;&gt;&lt;![endif]--&gt;&lt;script&gt;', $html);
            $this->assertStringNotContainsString('<script>', $html);
            $this->assertStringNotContainsString('"><![endif]--><', $html);
        }
    }

    #[Test]
    #[DataProvider('widths')]
    public function it_sets_the_width_of_the_components_inside(string $attributes, int $expected): void
    {
        $html = $this->html(<<<BLADE
            <x-mjml>
                <x-mj-body width="500px">
                    <x-mj-hero {$attributes}><x-mj-image padding="0" /></x-mj-hero>
                </x-mj-body>
            </x-mjml>
            BLADE);

        $this->assertMatchesRegularExpression("~<img [^>]*width=\"{$expected}\">~", $html);
    }

    /**
     * Attributes of a hero, and the height of its cell.
     *
     * @return array<string, array{string, string|null}>
     */
    public static function heights(): array
    {
        return [
            'none' => ['', '0'],
            'height' => ['height="400px"', '400'],
            'height and padding' => ['height="400px" padding="50px 20px"', '300'],
            'height that is not a number' => ['height="auto"', null],
            'empty height' => ['height=""', null],
            'height that follows the image' => ['height="400px" mode="fluid-height"', null],
        ];
    }

    /**
     * Attributes of a hero, and the cells next to it.
     *
     * @return array<string, array{string, int, string}>
     */
    public static function ratios(): array
    {
        $image = 'background-width="600px" background-height="300px"';

        return [
            'fixed height' => [$image, 0, 'padding-bottom:50%;'],
            'fluid height' => ["{$image} mode=\"fluid-height\"", 2, 'padding-bottom:50%;'],
            'fluid height without the size of the image' => ['mode="fluid-height"', 2, ''],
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
            'every attribute with a fixed height' => ['fixed-height'],
            'every attribute with a fluid height' => ['fluid-height'],
            'sizes that do not come out even' => ['sizes'],
            'attributes set in the head' => ['inherited'],
            'empty attributes' => ['empty'],
            'components, comments and text' => ['contents'],
            'in a wrapper and an email with a width of its own' => ['wrapped'],
        ];
    }

    /**
     * Contents of a hero and the number of texts rendered.
     *
     * @return array<string, array{string, int}>
     */
    public static function templates(): array
    {
        $text = '<x-mj-text css-class="row">Lorem ipsum</x-mj-text>';

        return [
            'in a loop' => ["@foreach([1, 2, 3] as \$item) {$text} @endforeach", 3],
            'behind a condition' => ["@if(false) {$text} @else {$text} @endif", 1],
            'in a tag' => ["<div>{$text}</div>", 1],
            'in a Blade comment' => ["{{-- {$text} --}}", 0],
        ];
    }

    /**
     * Attributes of a hero, and the width they leave.
     *
     * @return array<string, array{string, int}>
     */
    public static function widths(): array
    {
        return [
            'none' => ['', 500],
            'padding' => ['padding="20px 30px"', 440],
            'padding on one side' => ['padding="20px 30px" padding-left="0"', 470],
            'inner padding' => ['inner-padding="20px 30px"', 500],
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
