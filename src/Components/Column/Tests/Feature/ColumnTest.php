<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Column\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\Concerns\RegistersStandIns;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ColumnTest extends TestCase
{
    use ComparesWithMjml;
    use RegistersStandIns;

    #[Test]
    public function it_renders_its_components(): void
    {
        $html = $this->email('<x-mj-column><x-mj-raw><p>Hello John Doe</p></x-mj-raw></x-mj-column>');

        $this->assertMatchesRegularExpression('~<tbody>\s*<p>Hello John Doe</p>\s*</tbody>~', $html);
    }

    #[Test]
    public function it_puts_components_in_cells(): void
    {
        $html = $this->email('<x-mj-column><x-mj-text align="center" css-class="intro" padding="5px" /></x-mj-column>');

        $this->assertMatchesRegularExpression(
            '~<tbody>\s*<tr>\s*<td\s+align="center"\s+class="intro"\s+style="font-size:0px;padding:5px;word-break:break-word;">~',
            $html,
        );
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
            $this->email('<x-mj-column />'),
            $this->email('<x-mj-column>Lorem ipsum <p>dolor sit amet</p></x-mj-column>'),
        );
    }

    #[Test]
    public function it_puts_no_cell_around_components_of_the_head(): void
    {
        $this->assertSame(
            $this->email('<x-mj-column />'),
            $this->email('<x-mj-column><x-mj-title>Lorem ipsum</x-mj-title></x-mj-column>'),
        );
    }

    #[Test]
    public function it_leaves_out_attributes_mjml_does_not_have(): void
    {
        $this->assertSame(
            $this->email('<x-mj-column />'),
            $this->email('<x-mj-column class="custom" id="column" mobile-width="mobileWidth" />'),
        );
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_renders_columns_written_with_blade(string $contents, string $expected): void
    {
        $html = $this->html("<x-mjml><x-mj-body><x-mj-section gutter=\"20px\">{$contents}</x-mj-section></x-mj-body></x-mjml>");

        preg_match_all('~<div\s+class="([^"]+) mj-outlook-group-fix"~', $html, $matches);

        $this->assertSame($expected, implode(', ', $matches[1]));
        $this->assertStringNotContainsString('mj-placeholder', $html);
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $attributes = [
            'align', 'background-color', 'border', 'border-bottom', 'border-left', 'border-radius', 'border-right',
            'border-top', 'css-class', 'direction', 'inner-background-color', 'inner-border', 'inner-border-bottom',
            'inner-border-left', 'inner-border-radius', 'inner-border-right', 'inner-border-top', 'vertical-align',
        ];

        $bound = Collection::make($attributes)
            ->map(fn (string $attribute): string => ":{$attribute}=\"\$value\"")
            ->implode(' ');

        foreach (['', 'padding="10px"'] as $padding) {
            $html = $this->html(
                "<x-mjml><x-mj-body><x-mj-section><x-mj-column {$bound} {$padding} /></x-mj-section></x-mj-body></x-mjml>",
                ['value' => '"><![endif]--><script>'],
            );

            $this->assertStringContainsString('&quot;&gt;&lt;![endif]--&gt;&lt;script&gt;', $html);
            $this->assertStringNotContainsString('<script>', $html);
            $this->assertStringNotContainsString('"><![endif]--><', $html);
        }
    }

    #[Test]
    #[DataProvider('widths')]
    public function it_sets_the_width_of_the_components_inside(string $columns, string $expected): void
    {
        $html = $this->html("<x-mjml><x-mj-body width=\"500px\"><x-mj-section>{$columns}</x-mj-section></x-mj-body></x-mjml>");

        preg_match_all('~<img width="(\d+)">~', $html, $matches);

        $this->assertSame($expected, implode(', ', $matches[1]));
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
            'every attribute but padding' => ['attributes'],
            'every attribute' => ['padding'],
            'widths' => ['widths'],
            'gutters' => ['gutters'],
            'attributes set in the head' => ['inherited'],
            'empty attributes' => ['empty'],
            'components, comments and text' => ['contents'],
            'in an email with a width of its own' => ['width'],
        ];
    }

    /**
     * Contents of a section with gutters, and the classes of its columns.
     *
     * @return array<string, array{string, string}>
     */
    public static function templates(): array
    {
        $column = '<x-mj-column />';
        $three = ['mj-column-per-31-111111 mj-column-gutter-3-1-per-3-333333', 'mj-column-per-31-111111 mj-column-gutter-3-2-per-3-333333', 'mj-column-per-31-111111 mj-column-gutter-3-3-per-3-333333'];

        return [
            'in a loop' => ["@foreach([1, 2, 3] as \$item) {$column} @endforeach", implode(', ', $three)],
            'behind a condition' => ["{$column} @if(false) {$column} @endif {$column} {$column}", implode(', ', $three)],
            'between comments' => [
                "{$column} <!-- Lorem ipsum --> {$column}",
                'mj-column-per-47-777778 mj-column-gutter-3-1-per-3-333333, mj-column-per-47-777778 mj-column-gutter-3-3-per-3-333333',
            ],
            'in a Blade comment' => ["{$column} {{-- {$column} --}}", 'mj-column-per-100 mj-column-gutter-1-1-per-3-333333'],
        ];
    }

    /**
     * Columns and the width they leave for an image each.
     *
     * @return array<string, array{string, string}>
     */
    public static function widths(): array
    {
        $image = '<x-mj-image />';

        return [
            'shared' => ["<x-mj-column>{$image}</x-mj-column><x-mj-column>{$image}</x-mj-column>", '250, 250'],
            'shared unevenly' => [str_repeat("<x-mj-column>{$image}</x-mj-column>", 3), '166, 166, 166'],
            'in percent' => ["<x-mj-column width=\"30%\">{$image}</x-mj-column>", '150'],
            'in pixels' => ["<x-mj-column width=\"120px\">{$image}</x-mj-column>", '120'],
            'padding' => ["<x-mj-column padding=\"10px 20px\" padding-left=\"5px\">{$image}</x-mj-column>", '475'],
            'border' => ["<x-mj-column border=\"2px solid #000000\" border-right=\"3px solid #000000\">{$image}</x-mj-column>", '495'],
            'inner border' => ["<x-mj-column inner-border=\"4px solid #000000\">{$image}</x-mj-column>", '492'],
        ];
    }

    /**
     * Render an email with the given contents in a section.
     */
    private function email(string $contents): string
    {
        return $this->html("<x-mjml><x-mj-body><x-mj-section>{$contents}</x-mj-section></x-mj-body></x-mjml>");
    }
}
