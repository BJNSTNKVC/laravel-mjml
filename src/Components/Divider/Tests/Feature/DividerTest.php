<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Divider\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class DividerTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_renders_a_line(): void
    {
        $html = $this->email('<x-mj-divider />');

        $this->assertMatchesRegularExpression(
            '~<p\s+style="border-top:solid 4px #000000;font-size:1px;margin:0px auto;width:100%;"\s*></p>~',
            $html,
        );
    }

    #[Test]
    public function it_renders_the_line_as_a_table_in_outlook(): void
    {
        $table = $this->outlook('<x-mj-divider />');

        $this->assertStringContainsString(
            'style="border-top:solid 4px #000000;font-size:1px;margin:0px auto;width:550px;" width="550px"',
            $table,
        );
        $this->assertStringContainsString('<td style="height:0;line-height:0;">&nbsp;</td>', $table);
    }

    #[Test]
    public function it_puts_itself_in_a_cell_of_the_column(): void
    {
        $html = $this->email('<x-mj-divider container-background-color="#fff" css-class="line" padding="5px" />');

        $this->assertMatchesRegularExpression(
            '~<td\s+align="center"\s+class="line"\s+style="background:#ffffff;font-size:0px;padding:5px;word-break:break-word;">~',
            $html,
        );
    }

    #[Test]
    #[DataProvider('alignments')]
    public function it_aligns_the_line(string $align, string $margin): void
    {
        $markup = '<x-mj-divider :align="$align" width="50%" />';
        $data = ['align' => $align];

        $this->assertStringContainsString("margin:{$margin};width:50%;", $this->email($markup, $data));
        $this->assertStringContainsString("<table align=\"{$align}\"", $this->outlook($markup, $data));
        $this->assertStringContainsString("margin:{$margin};width:275px;", $this->outlook($markup, $data));
    }

    #[Test]
    public function it_draws_the_line_with_its_border(): void
    {
        $markup = '<x-mj-divider border-color="#f00" border-style="dashed" border-width="1px" />';

        $this->assertSame(2, substr_count($this->email($markup), 'border-top:dashed 1px #ff0000;'));
    }

    #[Test]
    public function it_takes_its_width(): void
    {
        $markup = '<x-mj-divider :width="$width" />';
        $data = ['width' => '200px'];

        $this->assertSame(2, substr_count($this->email($markup, $data), 'margin:0px auto;width:200px;'));
        $this->assertStringContainsString('width="200px"', $this->outlook($markup, $data));
    }

    #[Test]
    public function it_fits_its_column_in_outlook(): void
    {
        $html = $this->html(<<<'BLADE'
            <x-mjml>
                <x-mj-body>
                    <x-mj-section>
                        <x-mj-column width="25%" padding="0 10px"><x-mj-divider /></x-mj-column>
                        <x-mj-column width="75%"><x-mj-divider width="50%" /></x-mj-column>
                    </x-mj-section>
                </x-mj-body>
            </x-mjml>
            BLADE);

        $this->assertStringContainsString('width="80px"', $html);
        $this->assertStringContainsString('width="200px"', $html);
    }

    #[Test]
    #[DataProvider('fixtures')]
    public function it_matches_the_official_output(string $fixture): void
    {
        $this->assertMatchesMjml(__DIR__."/../Fixtures/{$fixture}.mjml");
    }

    #[Test]
    public function it_leaves_out_what_is_written_inside(): void
    {
        $this->assertSame(
            $this->email('<x-mj-divider />'),
            $this->email('<x-mj-divider>Lorem ipsum <x-mj-text>Hello John Doe</x-mj-text></x-mj-divider>'),
        );
    }

    #[Test]
    public function it_leaves_out_attributes_mjml_does_not_use(): void
    {
        $this->assertSame(
            $this->email('<x-mj-divider />'),
            $this->email('<x-mj-divider class="custom" id="line" border="1px solid #ff0000" height="50px" />'),
        );
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $attributes = [
            'align', 'border-color', 'border-style', 'border-width', 'container-background-color', 'css-class',
            'padding', 'padding-bottom', 'padding-left', 'padding-right', 'padding-top', 'width',
        ];

        $bound = Collection::make($attributes)
            ->map(fn (string $attribute): string => ":{$attribute}=\"\$value\"")
            ->implode(' ');

        $html = $this->email("<x-mj-divider {$bound} />", ['value' => '"><![endif]--><script>']);

        $this->assertStringContainsString('&quot;&gt;&lt;![endif]--&gt;&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('"><![endif]--><', $html);
    }

    /**
     * Alignments, with the margin that puts the line there.
     *
     * @return array<string, array{string, string}>
     */
    public static function alignments(): array
    {
        return [
            'left' => ['left', '0px'],
            'center' => ['center', '0px auto'],
            'right' => ['right', '0px 0px 0px auto'],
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
            'columns that take up part of the email' => ['columns'],
            'attributes set in the head' => ['inherited'],
            'empty attributes' => ['empty'],
            'text inside' => ['contents'],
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
     * Markup right after the line, for classic Outlook only.
     *
     * @param  array<string, mixed>  $data
     */
    private function outlook(string $contents, array $data = []): string
    {
        preg_match('~</p>\s*<!--\[if mso \| IE]>(.*?)<!\[endif]-->~s', $this->email($contents, $data), $matches);

        return $matches[1] ?? '';
    }
}
