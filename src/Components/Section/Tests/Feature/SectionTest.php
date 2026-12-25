<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Section\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\Concerns\RegistersStandIns;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class SectionTest extends TestCase
{
    use ComparesWithMjml;
    use RegistersStandIns;

    #[Test]
    public function it_renders_its_components(): void
    {
        $html = $this->email('<x-mj-section><x-mj-raw><p>Hello John Doe</p></x-mj-raw></x-mj-section>');

        $this->assertMatchesRegularExpression('~<td\s[^>]*>\s*<!--.*?-->\s*<p>Hello John Doe</p>\s*<!--.*?-->\s*</td>~s', $html);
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
            $this->email('<x-mj-section />'),
            $this->email('<x-mj-section>Lorem ipsum <p>dolor sit amet</p></x-mj-section>'),
        );
    }

    #[Test]
    public function it_renders_as_if_components_of_the_head_were_not_there(): void
    {
        $columns = '<x-mj-column /><x-mj-column />';

        $this->assertSame(
            $this->email("<x-mj-section>{$columns}</x-mj-section>"),
            $this->email("<x-mj-section>{$columns}<x-mj-font name=\"Lato\" href=\"https://example.com\" /></x-mj-section>"),
        );
    }

    #[Test]
    public function it_leaves_out_attributes_mjml_does_not_have(): void
    {
        $this->assertSame(
            $this->email('<x-mj-section />'),
            $this->email('<x-mj-section class="custom" id="section" width="300px" />'),
        );
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_renders_components_written_with_blade(string $contents, int $count): void
    {
        $html = $this->email("<x-mj-section>{$contents}</x-mj-section>");

        $this->assertSame($count, preg_match_all('~<div\s+class="mj-column-per-~', $html));
        $this->assertSame($count, preg_match_all('~<td\s+style="vertical-align:top;~', $html));
        $this->assertStringNotContainsString('mj-placeholder', $html);
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $attributes = [
            'background-color', 'background-position', 'background-repeat', 'background-size', 'background-url', 'border',
            'border-bottom', 'border-left', 'border-radius', 'border-right', 'border-top', 'css-class', 'direction',
            'padding', 'padding-bottom', 'padding-left', 'padding-right', 'padding-top', 'text-align',
        ];

        $bound = Collection::make($attributes)
            ->map(fn (string $attribute): string => ":{$attribute}=\"\$value\"")
            ->implode(' ');

        foreach (['', 'full-width="full-width"'] as $width) {
            $html = $this->html(
                "<x-mjml><x-mj-body><x-mj-section {$bound} {$width} /></x-mj-body></x-mjml>",
                ['value' => '"><![endif]--><script>'],
            );

            $this->assertStringContainsString('&quot;&gt;&lt;![endif]--&gt;&lt;script&gt;', $html);
            $this->assertStringNotContainsString('<script>', $html);
            $this->assertStringNotContainsString('"><![endif]--><', $html);
        }
    }

    #[Test]
    #[DataProvider('widths')]
    public function it_sets_the_width_of_the_components_inside(string $attributes, int $expected): void
    {
        $html = $this->html(
            "<x-mjml><x-mj-body width=\"500px\"><x-mj-section {$attributes}><x-mj-image /></x-mj-section></x-mj-body></x-mjml>",
        );

        $this->assertStringContainsString("<img width=\"{$expected}\">", $html);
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
            'positions of the image' => ['positions'],
            'sizes of the image' => ['sizes'],
            'as wide as the screen' => ['full-width'],
            'as wide as the screen with an image' => ['full-width-image'],
            'attributes set in the head' => ['inherited'],
            'empty attributes' => ['empty'],
            'components, comments and text' => ['contents'],
            'columns' => ['columns'],
            'in an email with a width of its own' => ['width'],
        ];
    }

    /**
     * Contents of a section and the number of columns rendered.
     *
     * @return array<string, array{string, int}>
     */
    public static function templates(): array
    {
        $column = '<x-mj-column />';

        return [
            'in a loop' => ["@foreach([1, 2, 3] as \$item) {$column} @endforeach", 3],
            'behind a condition' => ["@if(false) {$column} @else {$column} @endif", 1],
            'in a tag' => ["<div>{$column}</div>", 1],
            'in a Blade comment' => ["{{-- {$column} --}}", 0],
        ];
    }

    /**
     * Attributes and the width they leave.
     *
     * @return array<string, array{string, int}>
     */
    public static function widths(): array
    {
        return [
            'none' => ['', 500],
            'padding' => ['padding="20px 30px"', 440],
            'padding on one side' => ['padding="20px 30px" padding-left="10px"', 460],
            'border' => ['border="2px solid #000000"', 496],
            'border on one side' => ['border-right="2px solid #000000"', 498],
            'as wide as the screen' => ['full-width="full-width"', 500],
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
