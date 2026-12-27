<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Group\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class GroupTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_renders_its_columns(): void
    {
        $html = $this->email('<x-mj-group><x-mj-column><x-mj-text>Hello John Doe</x-mj-text></x-mj-column></x-mj-group>');

        $this->assertMatchesRegularExpression('~mj-column-per-100 mj-outlook-group-fix.*Hello John Doe</div>~s', $html);
    }

    #[Test]
    #[DataProvider('backgrounds')]
    public function it_colors_its_table_in_classic_outlook(string $color, string $expected): void
    {
        $html = $this->email("<x-mj-group background-color=\"{$color}\" />");

        $this->assertStringContainsString("background-color:{$color};", $html);
        $this->assertMatchesRegularExpression("~<!--\[if mso \| IE\]><table{$expected}\s+border=\"0\"~", $html);
    }

    #[Test]
    #[DataProvider('phones')]
    public function it_keeps_its_columns_side_by_side_on_phones(string $attributes, string $contents, string $expected): void
    {
        $html = $this->html(
            "<x-mjml><x-mj-body><x-mj-section padding=\"0\" {$attributes}>{$contents}</x-mj-section></x-mj-body></x-mjml>",
        );

        $widths = Str::matchAll('~vertical-align:top;width:([^;"]+%)[;"]~', $html);

        $this->assertSame($expected, $widths->implode(', '));
    }

    #[Test]
    public function it_leaves_the_gutter_out_of_the_head(): void
    {
        $html = $this->html(<<<'BLADE'
            <x-mjml>
                <x-mj-body>
                    <x-mj-section gutter="20px">
                        <x-mj-group><x-mj-column /><x-mj-column /></x-mj-group>
                    </x-mj-section>
                </x-mj-body>
            </x-mjml>
            BLADE);

        $this->assertStringContainsString('class="mj-column-per-48-333333 mj-column-gutter-2-1-per-3-333333', $html);
        $this->assertStringNotContainsString('.mj-column-gutter-', $html);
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
            $this->email('<x-mj-group />'),
            $this->email('<x-mj-group>Lorem ipsum <p>dolor sit amet</p></x-mj-group>'),
        );
    }

    #[Test]
    public function it_puts_no_cell_around_components_of_the_head(): void
    {
        $this->assertSame(
            $this->email('<x-mj-group />'),
            $this->email('<x-mj-group><x-mj-title>Lorem ipsum</x-mj-title></x-mj-group>'),
        );
    }

    #[Test]
    public function it_leaves_out_attributes_mjml_does_not_have(): void
    {
        $this->assertSame(
            $this->email('<x-mj-group />'),
            $this->email('<x-mj-group class="custom" id="group" padding="10px" />'),
        );
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_renders_columns_written_with_blade(string $contents, string $expected): void
    {
        $html = $this->email("<x-mj-group>{$contents}</x-mj-group>");

        $classes = Str::matchAll('~<div\s+class="([^"]+) mj-outlook-group-fix"~', $html);

        $this->assertSame("mj-column-per-100, {$expected}", $classes->implode(', '));
        $this->assertStringNotContainsString('mj-placeholder', $html);
    }

    #[Test]
    public function it_renders_without_a_width_to_share(): void
    {
        $html = $this->html(<<<'BLADE'
            <x-mjml>
                <x-mj-body>
                    <x-mj-section gutter="20px">
                        <x-mj-group width="0px"><x-mj-column width="50px" /><x-mj-column /></x-mj-group>
                    </x-mj-section>
                </x-mj-body>
            </x-mjml>
            BLADE);

        $this->assertStringContainsString('vertical-align:top;width:0%;', $html);
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $attributes = ['align', 'background-color', 'css-class', 'direction', 'vertical-align'];

        $bound = Collection::make($attributes)
            ->map(fn (string $attribute): string => ":{$attribute}=\"\$value\"")
            ->implode(' ');

        $html = $this->html(
            "<x-mjml><x-mj-body><x-mj-section><x-mj-group {$bound}><x-mj-column {$bound} /></x-mj-group></x-mj-section></x-mj-body></x-mjml>",
            ['value' => '"><![endif]--><script>'],
        );

        $this->assertStringContainsString('&quot;&gt;&lt;![endif]--&gt;&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('"><![endif]--><', $html);
    }

    #[Test]
    #[DataProvider('widths')]
    public function it_sets_the_width_of_the_components_inside(string $contents, string $expected): void
    {
        $html = $this->html("<x-mjml><x-mj-body width=\"500px\"><x-mj-section>{$contents}</x-mj-section></x-mj-body></x-mjml>");

        $widths = Str::matchAll('~<img [^>]*width="(\d+)">~', $html);

        $this->assertSame($expected, $widths->implode(', '));
    }

    /**
     * Background colors, and the attribute of the Outlook table.
     *
     * @return array<string, array{string, string}>
     */
    public static function backgrounds(): array
    {
        return [
            'a color' => ['#f4f4f4', '\s+bgcolor="#f4f4f4"'],
            'none' => ['none', ''],
            'nothing' => ['', ''],
        ];
    }

    /**
     * Attributes and contents of a section, and the phone widths.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function phones(): array
    {
        $column = '<x-mj-column />';

        return [
            'shared' => ['', "<x-mj-group>{$column}{$column}</x-mj-group>", '50%, 50%'],
            'shared unevenly' => ['', "<x-mj-group>{$column}{$column}{$column}</x-mj-group>", '33%, 33%, 33%'],
            'in percent' => ['', "<x-mj-group><x-mj-column width=\"33.3333%\" />{$column}</x-mj-group>", '33.3333%, 50%'],
            'in pixels' => ['', "<x-mj-group><x-mj-column width=\"100px\" />{$column}</x-mj-group>", '16.666667%, 50%'],
            'empty' => ['', "<x-mj-group><x-mj-column width=\"\" />{$column}</x-mj-group>", '50%, 50%'],
            'gutter' => ['gutter="5%"', "<x-mj-group>{$column}{$column}</x-mj-group>", '47.5%, 47.5%'],
            'gutter and pixels' => ['gutter="20px"', '<x-mj-group><x-mj-column width="310px" /><x-mj-column width="310px" /></x-mj-group>', '50%, 50%'],
            'next to a column' => ['', "<x-mj-group>{$column}{$column}</x-mj-group>{$column}", '50%, 50%, 100%'],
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
            'widths' => ['widths'],
            'gutters' => ['gutters'],
            'attributes set in the head' => ['inherited'],
            'empty attributes' => ['empty'],
            'columns, comments and text' => ['contents'],
            'in an email with a width of its own' => ['width'],
        ];
    }

    /**
     * Contents of a group, and the classes of its columns.
     *
     * @return array<string, array{string, string}>
     */
    public static function templates(): array
    {
        $column = '<x-mj-column />';

        return [
            'in a loop' => ["@foreach([1, 2] as \$item) {$column} @endforeach", 'mj-column-per-50, mj-column-per-50'],
            'behind a condition' => ["{$column} @if(false) {$column} @endif {$column}", 'mj-column-per-50, mj-column-per-50'],
            'in a Blade comment' => ["{$column} {{-- {$column} --}}", 'mj-column-per-100'],
        ];
    }

    /**
     * Contents of a section, and the widths of the images.
     *
     * @return array<string, array{string, string}>
     */
    public static function widths(): array
    {
        $column = '<x-mj-column><x-mj-image padding="0" /></x-mj-column>';

        return [
            'shared' => ["<x-mj-group>{$column}{$column}</x-mj-group>", '250, 250'],
            'in percent' => ["<x-mj-group width=\"60%\">{$column}{$column}</x-mj-group>", '150, 150'],
            'in pixels' => ["<x-mj-group width=\"240px\">{$column}{$column}</x-mj-group>", '120, 120'],
            'next to a column' => ["<x-mj-group>{$column}{$column}</x-mj-group>{$column}", '125, 125, 250'],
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
