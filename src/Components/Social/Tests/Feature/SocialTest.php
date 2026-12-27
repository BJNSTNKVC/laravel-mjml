<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Social\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class SocialTest extends TestCase
{
    use ComparesWithMjml;

    /**
     * Address MJML loads its icons from.
     */
    private const string OFFICIAL_ICONS = 'https://www.mailjet.com/images/theme/v1/icons/ico-social/';

    #[Test]
    public function it_puts_the_networks_in_a_row(): void
    {
        $html = $this->email('<x-mj-social><x-mj-social-element name="x" /><x-mj-social-element name="web" /></x-mj-social>');

        $this->assertSame(2, Str::substrCount($html, '<table align="center" border="0" cellpadding="0" cellspacing="0" role="presentation" style="float:none;display:inline-table;">'));
        $this->assertCount(2, Str::matchAll('~<!--\[if mso \| IE]>(?:</td>)?(?:<table [^>]*><tr>)?<td><!\[endif]-->~', $html));
    }

    #[Test]
    #[DataProvider('lists')]
    public function it_puts_the_networks_in_a_list(string $mode): void
    {
        $html = $this->email("<x-mj-social mode=\"{$mode}\"><x-mj-social-element name=\"x\" /><x-mj-social-element name=\"web\" /></x-mj-social>");

        $this->assertStringContainsString('<table border="0" cellpadding="0" cellspacing="0" role="presentation" style="margin:0px;">', $html);
        $this->assertStringNotContainsString('inline-table', $html);
    }

    #[Test]
    public function it_puts_itself_in_a_cell_of_the_column(): void
    {
        $html = $this->email('<x-mj-social align="right" container-background-color="#fff" css-class="networks" padding="5px" />');

        $this->assertMatchesRegularExpression(
            '~<td\s+align="right"\s+class="networks"\s+style="background:#ffffff;font-size:0px;padding:5px;word-break:break-word;">~',
            $html,
        );
    }

    #[Test]
    #[DataProvider('shared')]
    public function it_passes_an_attribute_on_to_its_networks(string $attribute, string $value, string $style): void
    {
        $network = '<x-mj-social-element href="https://example.com" name="x">Lorem ipsum</x-mj-social-element>';

        $this->assertStringNotContainsString($style, $this->email("<x-mj-social>{$network}</x-mj-social>"));
        $this->assertStringContainsString($style, $this->email("<x-mj-social {$attribute}=\"{$value}\">{$network}</x-mj-social>"));
    }

    #[Test]
    public function it_passes_its_attributes_on_only_to_its_own_networks(): void
    {
        $html = $this->email('<x-mj-social color="#ff0000" /><x-mj-social><x-mj-social-element>Lorem ipsum</x-mj-social-element></x-mj-social>');

        $this->assertStringNotContainsString('#ff0000', $html);
        $this->assertStringContainsString('color:#333333;', $html);
    }

    #[Test]
    public function it_loads_the_font_of_its_text(): void
    {
        $this->assertStringContainsString(
            'https://fonts.googleapis.com/css?family=Lato',
            $this->email('<x-mj-social font-family="Lato, Arial"><x-mj-social-element>Lorem ipsum</x-mj-social-element></x-mj-social>'),
        );
    }

    #[Test]
    #[DataProvider('fixtures')]
    public function it_matches_the_official_output(string $fixture): void
    {
        $path = __DIR__."/../Fixtures/{$fixture}";
        $official = (string) file_get_contents("{$path}.html");

        $this->assertSameMarkup(
            Str::replace(self::OFFICIAL_ICONS, 'http://localhost/vendor/mjml/social/', $official),
            $this->html((string) file_get_contents("{$path}.mjml")),
        );
    }

    #[Test]
    public function it_leaves_out_text_and_tags(): void
    {
        $this->assertSame(
            $this->email('<x-mj-social />'),
            $this->email('<x-mj-social>Lorem ipsum <p>dolor sit amet</p></x-mj-social>'),
        );
    }

    #[Test]
    public function it_puts_no_cell_around_components_of_the_head(): void
    {
        $this->assertSame(
            $this->email('<x-mj-social />'),
            $this->email('<x-mj-social><x-mj-title>Lorem ipsum</x-mj-title></x-mj-social>'),
        );
    }

    #[Test]
    public function it_leaves_out_unknown_attributes(): void
    {
        $this->assertSame(
            $this->email('<x-mj-social />'),
            $this->email('<x-mj-social class="custom" id="networks" table-layout="fixed" vertical-align="top" />'),
        );
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_renders_networks_written_with_blade(string $contents, int $count): void
    {
        $html = $this->email("<x-mj-social>{$contents}</x-mj-social>");

        $this->assertSame($count, Str::substrCount($html, 'class="network"'));
        $this->assertStringNotContainsString('mj-placeholder', $html);
    }

    #[Test]
    #[DataProvider('modes')]
    public function it_escapes_its_attributes(string $mode): void
    {
        $attributes = [
            'align', 'border', 'border-radius', 'color', 'container-background-color', 'css-class', 'font-family',
            'font-size', 'font-style', 'font-weight', 'icon-height', 'icon-padding', 'icon-size', 'inner-padding',
            'line-height', 'padding', 'padding-bottom', 'padding-left', 'padding-right', 'padding-top',
            'text-decoration', 'text-padding',
        ];

        $bound = Collection::make($attributes)
            ->map(fn (string $attribute): string => ":{$attribute}=\"\$value\"")
            ->implode(' ');

        $html = $this->email(
            "<x-mj-social {$bound} mode=\"{$mode}\"><x-mj-social-element name=\"x\">Lorem ipsum</x-mj-social-element></x-mj-social>",
            ['value' => '"><![endif]--><script>'],
        );

        $this->assertStringContainsString('&quot;&gt;&lt;![endif]--&gt;&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('"><![endif]--><', $html);
    }

    /**
     * Modes that put the networks below each other.
     *
     * @return array<string, array{string}>
     */
    public static function lists(): array
    {
        return [
            'vertical' => ['vertical'],
            'empty' => [''],
            'unknown' => ['diagonal'],
        ];
    }

    /**
     * Attributes for the networks, with the style they give them.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function shared(): array
    {
        return [
            'border' => ['border', '1px solid #ff0000', 'style="border:1px solid #ff0000;'],
            'border radius' => ['border-radius', '8px', 'border-radius:8px;'],
            'color' => ['color', '#ff0000', 'color:#ff0000;'],
            'font family' => ['font-family', 'Arial, sans-serif', 'font-family:Arial, sans-serif;'],
            'font size' => ['font-size', '20px', 'font-size:20px;'],
            'font style' => ['font-style', 'italic', 'font-style:italic;'],
            'font weight' => ['font-weight', '700', 'font-weight:700;'],
            'icon height' => ['icon-height', '40px', 'height:40px;vertical-align:middle;width:20px;'],
            'icon padding' => ['icon-padding', '5px', '"padding:5px;font-size:0;'],
            'icon size' => ['icon-size', '30px', 'height:30px;vertical-align:middle;width:30px;'],
            'inner padding' => ['inner-padding', '7px', 'padding:7px;vertical-align:middle;'],
            'line height' => ['line-height', '30px', 'line-height:30px;'],
            'text decoration' => ['text-decoration', 'underline', 'text-decoration:underline;'],
            'text padding' => ['text-padding', '9px', 'vertical-align:middle;padding:9px;'],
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
            'every network' => ['networks'],
            'every attribute in a row' => ['horizontal'],
            'every attribute in a list' => ['vertical'],
            'sizes of the icons' => ['sizes'],
            'attributes set in the head and passed on' => ['inherited'],
            'empty attributes' => ['empty'],
            'tags, entities, comments and raw contents' => ['contents'],
        ];
    }

    /**
     * Contents of the component and the number of networks rendered.
     *
     * @return array<string, array{string, int}>
     */
    public static function templates(): array
    {
        $network = '<x-mj-social-element css-class="network" name="x" />';

        return [
            'in a loop' => ["@foreach([1, 2, 3] as \$item) {$network} @endforeach", 3],
            'behind a condition' => ["@if(false) {$network} @else {$network} @endif", 1],
            'in a tag' => ["<div>{$network}</div>", 1],
            'in a Blade comment' => ["{{-- {$network} --}}", 0],
        ];
    }

    /**
     * Ways to lay out the networks.
     *
     * @return array<string, array{string}>
     */
    public static function modes(): array
    {
        return [
            'row' => ['horizontal'],
            'list' => ['vertical'],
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
}
