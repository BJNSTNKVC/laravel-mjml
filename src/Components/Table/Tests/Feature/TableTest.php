<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Table\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class TableTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_renders_a_table(): void
    {
        $html = $this->email('<x-mj-table><tr><th>Item</th></tr><tr><td>Lorem ipsum</td></tr></x-mj-table>');

        $this->assertSame(
            '<table border="0" cellpadding="0" cellspacing="0" style="color:#000000;font-family:Ubuntu, Helvetica, Arial, sans-serif;font-size:13px;line-height:22px;table-layout:auto;width:100%;border:none;" width="100%">',
            $this->table($html),
        );
        $this->assertMatchesRegularExpression('~>\s*<tr><th>Item</th></tr><tr><td>Lorem ipsum</td></tr>\s*</table>~', $html);
    }

    #[Test]
    public function it_puts_itself_in_a_cell_of_the_column(): void
    {
        $html = $this->email('<x-mj-table align="center" container-background-color="#fff" css-class="order" padding="5px" />');

        $this->assertMatchesRegularExpression(
            '~<td\s+align="center"\s+class="order"\s+style="background:#ffffff;font-size:0px;padding:5px;word-break:break-word;">~',
            $html,
        );
    }

    #[Test]
    public function it_keeps_the_rows_blade_rendered(): void
    {
        $html = $this->email(
            '<x-mj-table>@foreach($items as $item => $price)<tr><td>{{ $item }}</td><td>{{ $price }}</td></tr>@endforeach</x-mj-table>',
            ['items' => ['Lorem ipsum' => 10, '<b>Dolor</b>' => 20]],
        );

        $this->assertStringContainsString('<tr><td>Lorem ipsum</td><td>10</td></tr>', $html);
        $this->assertStringContainsString('<tr><td>&lt;b&gt;Dolor&lt;/b&gt;</td><td>20</td></tr>', $html);
    }

    #[Test]
    public function it_draws_a_border_around_the_table(): void
    {
        $table = $this->table($this->email('<x-mj-table border="1px solid #cccccc" />'));

        $this->assertStringContainsString(';border:1px solid #cccccc;', $table);
        $this->assertStringContainsString('border="0"', $table);
    }

    #[Test]
    public function it_pads_its_cells(): void
    {
        $this->assertStringContainsString(
            'cellpadding="10" cellspacing="0"',
            $this->table($this->email('<x-mj-table cellpadding="10" />')),
        );
    }

    #[Test]
    public function it_puts_space_between_its_cells(): void
    {
        $table = $this->table($this->email('<x-mj-table cellspacing="5" />'));

        $this->assertStringContainsString('cellpadding="0" cellspacing="5"', $table);
        $this->assertStringContainsString(';border-collapse:separate;"', $table);
    }

    #[Test]
    #[DataProvider('styles')]
    public function it_styles_its_text(string $attribute, string $value, string $style): void
    {
        $table = $this->table($this->email("<x-mj-table {$attribute}=\"{$value}\" />"));

        $this->assertMatchesRegularExpression('~[";]'.preg_quote($style, '~').';~', $table);
    }

    #[Test]
    public function it_loads_the_font_of_its_text(): void
    {
        $this->assertStringContainsString(
            'https://fonts.googleapis.com/css?family=Lato',
            $this->email('<x-mj-table font-family="Lato, Arial" />'),
        );
    }

    #[Test]
    public function it_takes_a_role(): void
    {
        $this->assertStringContainsString(
            ' role="presentation" ',
            $this->table($this->email('<x-mj-table role="presentation" />')),
        );
    }

    #[Test]
    public function it_lays_out_its_columns(): void
    {
        $this->assertStringContainsString(
            ';table-layout:fixed;',
            $this->table($this->email('<x-mj-table table-layout="fixed" />')),
        );
    }

    #[Test]
    #[DataProvider('widths')]
    public function it_takes_its_width(string $width, string $style, string $attribute): void
    {
        $table = $this->table($this->email("<x-mj-table width=\"{$width}\" />"));

        $this->assertStringContainsString(";{$style};", $table);
        $this->assertStringEndsWith("\" {$attribute}>", $table);
    }

    #[Test]
    public function it_has_no_width_attribute_without_a_number(): void
    {
        $this->assertStringNotContainsString(
            ' width="',
            $this->table($this->email('<x-mj-table width="wide" />')),
        );
    }

    #[Test]
    #[DataProvider('fixtures')]
    public function it_matches_the_official_output(string $fixture): void
    {
        $this->assertMatchesMjml(__DIR__."/../Fixtures/{$fixture}.mjml");
    }

    #[Test]
    public function it_leaves_out_attributes_mjml_does_not_use(): void
    {
        $this->assertSame(
            $this->email('<x-mj-table />'),
            $this->email('<x-mj-table class="custom" id="order" bgcolor="#ffffff" font-weight="700" vertical-align="top" />'),
        );
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $attributes = [
            'align', 'border', 'cellpadding', 'cellspacing', 'color', 'container-background-color', 'css-class',
            'font-family', 'font-size', 'line-height', 'padding', 'padding-bottom', 'padding-left', 'padding-right',
            'padding-top', 'role', 'table-layout', 'width',
        ];

        $bound = Collection::make($attributes)
            ->map(fn (string $attribute): string => ":{$attribute}=\"\$value\"")
            ->implode(' ');

        $html = $this->email("<x-mj-table {$bound} />", ['value' => '"><![endif]--><script>50%']);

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
            'color' => ['color', '#ff0000', 'color:#ff0000'],
            'font family' => ['font-family', 'Arial, sans-serif', 'font-family:Arial, sans-serif'],
            'font size' => ['font-size', '20px', 'font-size:20px'],
            'line height' => ['line-height', '30px', 'line-height:30px'],
        ];
    }

    /**
     * Widths, with their style and HTML attribute.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function widths(): array
    {
        return [
            'percent' => ['50%', 'width:50%', 'width="50%"'],
            'pixels' => ['300px', 'width:300px', 'width="300"'],
            'automatic' => ['auto', 'width:auto', 'width="auto"'],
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
            'attributes set in the head' => ['inherited'],
            'empty attributes' => ['empty'],
            'every part of a table' => ['contents'],
        ];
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

    /**
     * Opening tag of the table, on one line.
     */
    private function table(string $html): string
    {
        return Str::of($html)
            ->match('~<table [^>]*table-layout:[^>]*>~')
            ->replaceMatches(['~\s+~', '~ >$~'], [' ', '>'])
            ->toString();
    }
}
