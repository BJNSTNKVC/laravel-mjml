<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Button\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ButtonTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_renders_a_button(): void
    {
        $html = $this->email('<x-mj-button href="https://example.com">Hello John Doe</x-mj-button>');

        $this->assertStringContainsString('style="border-collapse:separate;line-height:100%;"', $html);
        $this->assertSame(
            '<td align="center" bgcolor="#414141" role="presentation" style="border:none;border-radius:3px;cursor:auto;mso-padding-alt:10px 25px;background:#414141;" valign="middle">',
            $this->cell($html),
        );
        $this->assertSame(
            '<a href="https://example.com" style="display:inline-block;background:#414141;color:#ffffff;font-family:Ubuntu, Helvetica, Arial, sans-serif;font-size:13px;font-weight:normal;line-height:120%;margin:0;text-decoration:none;text-transform:none;padding:10px 25px;mso-padding-alt:0px;border-radius:3px;" target="_blank">',
            $this->content($html),
        );
        $this->assertMatchesRegularExpression('~>\s*Hello John Doe\s*</a>\s*</td>~', $html);
    }

    #[Test]
    public function it_puts_itself_in_a_cell_of_the_column(): void
    {
        $html = $this->email('<x-mj-button align="right" container-background-color="#fff" css-class="action" padding="5px">Lorem ipsum</x-mj-button>');

        $this->assertMatchesRegularExpression(
            '~<td\s+align="right"\s+class="action"\s+style="background:#ffffff;font-size:0px;padding:5px;word-break:break-word;">~',
            $html,
        );
    }

    #[Test]
    public function it_keeps_the_contents_blade_rendered(): void
    {
        $html = $this->email('<x-mj-button><b>Hello</b> {{ $name }}</x-mj-button>', ['name' => '<i>John Doe</i>']);

        $this->assertMatchesRegularExpression('~>\s*<b>Hello</b> &lt;i&gt;John Doe&lt;/i&gt;\s*</p>~', $html);
    }

    #[Test]
    public function it_colors_the_whole_button(): void
    {
        $html = $this->email('<x-mj-button background-color="#1d3557">Lorem ipsum</x-mj-button>');

        $this->assertStringContainsString('bgcolor="#1d3557"', $this->cell($html));
        $this->assertStringContainsString('background:#1d3557;', $this->cell($html));
        $this->assertStringContainsString('background:#1d3557;', $this->content($html));
    }

    #[Test]
    public function it_goes_without_a_color(): void
    {
        $html = $this->email('<x-mj-button background-color="none">Lorem ipsum</x-mj-button>');

        $this->assertStringNotContainsString('bgcolor', $this->cell($html));
        $this->assertStringContainsString('background:none;', $this->cell($html));
        $this->assertStringContainsString('background:none;', $this->content($html));
    }

    #[Test]
    public function it_draws_a_border_around_the_button(): void
    {
        $html = $this->email('<x-mj-button border="1px solid #cccccc" border-left="5px solid #cccccc">Lorem ipsum</x-mj-button>');

        $this->assertStringContainsString('style="border:1px solid #cccccc;border-left:5px solid #cccccc;', $this->cell($html));
        $this->assertStringNotContainsString('border:', $this->content($html));
    }

    #[Test]
    public function it_rounds_its_corners(): void
    {
        $html = $this->email('<x-mj-button border-radius="8px">Lorem ipsum</x-mj-button>');

        $this->assertStringContainsString('border-radius:8px;', $this->cell($html));
        $this->assertStringContainsString('border-radius:8px;', $this->content($html));
    }

    #[Test]
    #[DataProvider('styles')]
    public function it_styles_its_text(string $attribute, string $value, string $style): void
    {
        $html = $this->email("<x-mj-button {$attribute}=\"{$value}\">Lorem ipsum</x-mj-button>");

        $this->assertStringContainsString(";{$style};", $this->content($html));
    }

    #[Test]
    public function it_takes_its_height(): void
    {
        $html = $this->email('<x-mj-button height="50px">Lorem ipsum</x-mj-button>');

        $this->assertStringContainsString(';height:50px;', $this->cell($html));
        $this->assertStringNotContainsString(';height:', $this->content($html));
    }

    #[Test]
    #[DataProvider('unlinked')]
    public function it_is_a_paragraph_without_an_address(string $attributes): void
    {
        $html = $this->email("<x-mj-button {$attributes}>Lorem ipsum</x-mj-button>");

        $this->assertStringStartsWith('<p ', $this->content($html));
        $this->assertStringNotContainsString('target=', $this->content($html));
        $this->assertStringNotContainsString('<a ', $html);
        $this->assertStringContainsString('</p>', $html);
    }

    #[Test]
    public function it_pads_its_text(): void
    {
        $html = $this->email('<x-mj-button inner-padding="5px 10px">Lorem ipsum</x-mj-button>');

        $this->assertStringContainsString('mso-padding-alt:5px 10px;', $this->cell($html));
        $this->assertStringContainsString(';padding:5px 10px;mso-padding-alt:0px;', $this->content($html));
    }

    #[Test]
    public function it_describes_the_link(): void
    {
        $html = $this->email('<x-mj-button href="https://example.com" name="action" rel="noopener" target="_self" title="John Doe">Lorem ipsum</x-mj-button>');

        $this->assertStringStartsWith(
            '<a href="https://example.com" name="action" rel="noopener" title="John Doe" style=',
            $this->content($html),
        );
        $this->assertStringEndsWith('target="_self">', $this->content($html));
    }

    #[Test]
    public function it_aligns_its_text(): void
    {
        $html = $this->email('<x-mj-button text-align="left" vertical-align="top">Lorem ipsum</x-mj-button>');

        $this->assertStringContainsString(';text-align:left;', $this->cell($html));
        $this->assertStringEndsWith('valign="top">', $this->cell($html));
    }

    #[Test]
    public function it_takes_its_width(): void
    {
        $html = $this->email('<x-mj-button width="200px">Lorem ipsum</x-mj-button>');

        $this->assertStringContainsString('style="border-collapse:separate;width:200px;line-height:100%;"', $html);
        $this->assertStringContainsString('display:inline-block;width:150px;', $this->content($html));
    }

    #[Test]
    public function it_takes_part_of_its_column(): void
    {
        $html = $this->email('<x-mj-button width="50%">Lorem ipsum</x-mj-button>');

        $this->assertStringContainsString('style="border-collapse:separate;width:50%;line-height:100%;"', $html);
        $this->assertStringContainsString('display:inline-block;background:', $this->content($html));
    }

    #[Test]
    public function it_loads_the_font_of_its_text(): void
    {
        $this->assertStringContainsString(
            'https://fonts.googleapis.com/css?family=Lato',
            $this->email('<x-mj-button font-family="Lato, Arial">Lorem ipsum</x-mj-button>'),
        );
    }

    #[Test]
    #[DataProvider('fixtures')]
    public function it_matches_the_official_output(string $fixture): void
    {
        $this->assertMatchesMjml(__DIR__."/../Fixtures/{$fixture}.mjml");
    }

    #[Test]
    public function it_leaves_out_attributes_mjml_does_not_have(): void
    {
        $this->assertSame(
            $this->email('<x-mj-button>Lorem ipsum</x-mj-button>'),
            $this->email('<x-mj-button class="custom" id="action" onclick="alert()" type="submit">Lorem ipsum</x-mj-button>'),
        );
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $attributes = [
            'align', 'background-color', 'border', 'border-bottom', 'border-left', 'border-radius', 'border-right',
            'border-top', 'color', 'container-background-color', 'css-class', 'font-family', 'font-size', 'font-style',
            'font-weight', 'height', 'href', 'inner-padding', 'letter-spacing', 'line-height', 'name', 'padding',
            'padding-bottom', 'padding-left', 'padding-right', 'padding-top', 'rel', 'target', 'text-align',
            'text-decoration', 'text-transform', 'title', 'vertical-align', 'width',
        ];

        $bound = Collection::make($attributes)
            ->map(fn (string $attribute): string => ":{$attribute}=\"\$value\"")
            ->implode(' ');

        $html = $this->email("<x-mj-button {$bound}>Lorem ipsum</x-mj-button>", ['value' => '"><![endif]--><script>']);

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
            'font style' => ['font-style', 'italic', 'font-style:italic'],
            'font weight' => ['font-weight', '700', 'font-weight:700'],
            'letter spacing' => ['letter-spacing', '2px', 'letter-spacing:2px'],
            'line height' => ['line-height', '20px', 'line-height:20px'],
            'text decoration' => ['text-decoration', 'underline', 'text-decoration:underline'],
            'text transform' => ['text-transform', 'uppercase', 'text-transform:uppercase'],
        ];
    }

    /**
     * Attributes of buttons without an address.
     *
     * @return array<string, array{string}>
     */
    public static function unlinked(): array
    {
        return [
            'not written' => [''],
            'empty' => ['href=""'],
            'with a target' => ['target="_self"'],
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
            'links' => ['link'],
            'widths' => ['widths'],
            'attributes set in the head' => ['inherited'],
            'empty attributes' => ['empty'],
            'tags, entities and comments' => ['contents'],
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
     * Tag of the cell that draws the button.
     */
    private function cell(string $html): string
    {
        preg_match('~<td [^>]*role="presentation"[^>]*>~', $html, $matches);

        return $matches[0] ?? '';
    }

    /**
     * Tag around the text of the button.
     */
    private function content(string $html): string
    {
        preg_match('~<(?:a|p) [^>]*>~', $html, $matches);

        return $matches[0] ?? '';
    }
}
