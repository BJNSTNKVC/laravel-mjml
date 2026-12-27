<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Navbar\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class NavbarTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_puts_the_links_in_a_row(): void
    {
        $html = $this->email('<x-mj-navbar><x-mj-navbar-link>Home</x-mj-navbar-link><x-mj-navbar-link>Shop</x-mj-navbar-link></x-mj-navbar>');

        $this->assertSame(1, Str::substrCount($html, '<div class="mj-inline-links">'));
        $this->assertStringContainsString('<table align="center" border="0" cellpadding="0" cellspacing="0" role="presentation"><tr><td style="padding:15px 10px;"><![endif]-->', $html);
        $this->assertSame(2, Str::substrCount($html, '<td style="padding:15px 10px;"><![endif]-->'));
        $this->assertStringContainsString('</td></tr></table><![endif]-->', $html);
    }

    #[Test]
    public function it_puts_itself_in_a_cell_of_the_column(): void
    {
        $html = $this->email('<x-mj-navbar align="right" css-class="menu" padding="5px" />');

        $this->assertMatchesRegularExpression(
            '~<td\s+align="right"\s+class="menu"\s+style="font-size:0px;padding:5px;word-break:break-word;">~',
            $html,
        );
        $this->assertStringContainsString('<table align="right" ', $html);
    }

    #[Test]
    #[DataProvider('addresses')]
    public function it_starts_the_links_with_an_address(string $base, string $href, string $expected): void
    {
        $html = $this->email("<x-mj-navbar base-url=\"{$base}\"><x-mj-navbar-link href=\"{$href}\">Shop</x-mj-navbar-link></x-mj-navbar>");

        $this->assertStringContainsString("<a class=\"mj-link\" href=\"{$expected}\" ", $html);
    }

    #[Test]
    public function it_starts_only_its_own_links_with_an_address(): void
    {
        $html = $this->email('<x-mj-navbar base-url="https://example.com" /><x-mj-navbar><x-mj-navbar-link href="/shop">Shop</x-mj-navbar-link></x-mj-navbar>');

        $this->assertStringContainsString(' href="/shop"', $html);
    }

    #[Test]
    public function it_takes_the_color_behind_it_from_all_components(): void
    {
        $html = $this->html(<<<'BLADE'
            <x-mjml>
                <x-mj-head>
                    <x-mj-attributes><x-mj-all container-background-color="#f4f4f4" /></x-mj-attributes>
                </x-mj-head>
                <x-mj-body>
                    <x-mj-section><x-mj-column><x-mj-navbar /></x-mj-column></x-mj-section>
                </x-mj-body>
            </x-mjml>
            BLADE);

        $this->assertStringContainsString('style="background:#f4f4f4;font-size:0px;word-break:break-word;"', $html);
    }

    #[Test]
    #[DataProvider('folding')]
    public function it_folds_the_links_behind_an_icon(string $attribute): void
    {
        $checkbox = '<!--\[if !mso]><!--><input class="mj-menu-checkbox" id="([0-9a-f]{16})" style="display:none !important;max-height:0;visibility:hidden;" type="checkbox"><!--<!\[endif]-->';
        $label = '<label align="center" class="mj-menu-label" for="\1" ';

        $this->assertMatchesRegularExpression("~{$checkbox}.*{$label}~s", $this->email("<x-mj-navbar {$attribute} />"));
    }

    #[Test]
    #[DataProvider('unfolded')]
    public function it_always_shows_the_links_without_an_icon(string $attribute): void
    {
        $html = $this->email("<x-mj-navbar {$attribute} />");

        $this->assertStringNotContainsString('<input', $html);
        $this->assertStringNotContainsString('<label', $html);
    }

    #[Test]
    public function it_opens_each_navbar_on_its_own(): void
    {
        $html = $this->email('<x-mj-navbar hamburger="hamburger" /><x-mj-navbar hamburger="hamburger" />');

        $ids = Str::matchAll('~<input class="mj-menu-checkbox" id="([^"]+)"~', $html);

        $this->assertCount(2, $ids->unique());
    }

    #[Test]
    public function it_changes_the_icons(): void
    {
        $html = $this->email('<x-mj-navbar hamburger="hamburger" ico-close="&#10005;" ico-open="<b>Menu</b>" />');

        $this->assertMatchesRegularExpression('~<span class="mj-menu-icon-open" style="mso-hide:all;">\s*&lt;b&gt;Menu&lt;/b&gt;\s*</span>~', $html);
        $this->assertMatchesRegularExpression('~<span class="mj-menu-icon-close" style="display:none;mso-hide:all;">\s*✕\s*</span>~', $html);
    }

    #[Test]
    #[DataProvider('icons')]
    public function it_styles_the_icon(string $attribute, string $value, string $style): void
    {
        $styles = Str::match('~<label [^>]*style="([^"]*)"~', $this->email("<x-mj-navbar hamburger=\"hamburger\" {$attribute}=\"{$value}\" />"));

        $this->assertStringContainsString($style, $styles);
    }

    #[Test]
    public function it_loads_the_font_of_the_icon(): void
    {
        $font = 'https://fonts.googleapis.com/css?family=Lato';

        $this->assertStringContainsString($font, $this->email('<x-mj-navbar hamburger="hamburger" ico-font-family="Lato, Arial" />'));
        $this->assertStringNotContainsString($font, $this->email('<x-mj-navbar ico-font-family="Lato, Arial" />'));
    }

    #[Test]
    public function it_adds_its_styles_to_the_head_once(): void
    {
        $html = $this->email('<x-mj-navbar /><x-mj-navbar />');

        $this->assertSame(1, Str::substrCount($html, 'noinput.mj-menu-checkbox'));
        $this->assertStringContainsString('@media only screen and (max-width:479px) {', $html);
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
            $this->email('<x-mj-navbar />'),
            $this->email('<x-mj-navbar>Lorem ipsum <p>dolor sit amet</p></x-mj-navbar>'),
        );
    }

    #[Test]
    public function it_leaves_out_unknown_attributes(): void
    {
        $this->assertSame(
            $this->email('<x-mj-navbar />'),
            $this->email('<x-mj-navbar class="custom" id="menu" />'),
        );
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_renders_links_written_with_blade(string $contents, int $count): void
    {
        $html = $this->email("<x-mj-navbar>{$contents}</x-mj-navbar>");

        $this->assertSame($count, Str::substrCount($html, 'class="mj-link link"'));
        $this->assertStringNotContainsString('mj-placeholder', $html);
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $attributes = [
            'align', 'base-url', 'container-background-color', 'css-class', 'ico-align', 'ico-close', 'ico-color',
            'ico-font-family', 'ico-font-size', 'ico-line-height', 'ico-open', 'ico-padding', 'ico-padding-bottom',
            'ico-padding-left', 'ico-padding-right', 'ico-padding-top', 'ico-text-decoration', 'ico-text-transform',
            'padding', 'padding-bottom', 'padding-left', 'padding-right', 'padding-top',
        ];

        $bound = Collection::make($attributes)
            ->map(fn (string $attribute): string => ":{$attribute}=\"\$value\"")
            ->implode(' ');

        $html = $this->email(
            "<x-mj-navbar {$bound} hamburger=\"hamburger\"><x-mj-navbar-link href=\"/shop\">Shop</x-mj-navbar-link></x-mj-navbar>",
            ['value' => '"><![endif]--><script>'],
        );

        $this->assertStringContainsString('&quot;&gt;&lt;![endif]--&gt;&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('"><![endif]--><', $html);
    }

    /**
     * Addresses of a navbar and link, and both joined.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function addresses(): array
    {
        return [
            'path' => ['https://example.com', '/shop', 'https://example.com/shop'],
            'query' => ['https://example.com?a=1&amp;page=', 'shop', 'https://example.com?a=1&amp;page=shop'],
            'whole address' => ['https://example.com/', 'https://example.com', 'https://example.com/https://example.com'],
            'empty link' => ['https://example.com', '', 'https://example.com'],
            'empty base' => ['', '/shop', '/shop'],
        ];
    }

    /**
     * Attributes that fold the links on phones.
     *
     * @return array<string, array{string}>
     */
    public static function folding(): array
    {
        return [
            'as in MJML' => ['hamburger="hamburger"'],
            'without a value' => ['hamburger'],
            'bound' => [':hamburger="true"'],
        ];
    }

    /**
     * Attributes that leave the links unfolded.
     *
     * @return array<string, array{string}>
     */
    public static function unfolded(): array
    {
        return [
            'none' => [''],
            'empty' => ['hamburger=""'],
            'bound' => [':hamburger="false"'],
            'another value' => ['hamburger="menu"'],
        ];
    }

    /**
     * Attributes for the icon, with the style they give it.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function icons(): array
    {
        return [
            'color' => ['ico-color', '#f00', 'user-select:none;color:#ff0000;'],
            'font family' => ['ico-font-family', 'Arial, sans-serif', ';font-family:Arial, sans-serif;'],
            'font size' => ['ico-font-size', '40px', ';font-size:40px;'],
            'line height' => ['ico-line-height', '50px', ';line-height:50px;'],
            'padding' => ['ico-padding', '5px', ';padding:5px;'],
            'bottom padding' => ['ico-padding-bottom', '5px', ';padding:10px;padding-bottom:5px;'],
            'left padding' => ['ico-padding-left', '5px', ';padding:10px;padding-left:5px;'],
            'right padding' => ['ico-padding-right', '5px', ';padding:10px;padding-right:5px;'],
            'top padding' => ['ico-padding-top', '5px', ';padding:10px;padding-top:5px;'],
            'text decoration' => ['ico-text-decoration', 'underline', ';text-decoration:underline;'],
            'text transform' => ['ico-text-transform', 'none', ';text-transform:none;'],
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
            'with and without an icon' => ['hamburger'],
            'attributes set in the head' => ['inherited'],
            'empty attributes' => ['empty'],
            'tags, entities, comments and raw contents' => ['contents'],
        ];
    }

    /**
     * Contents of the component and the number of links rendered.
     *
     * @return array<string, array{string, int}>
     */
    public static function templates(): array
    {
        $link = '<x-mj-navbar-link css-class="link">Shop</x-mj-navbar-link>';

        return [
            'in a loop' => ["@foreach([1, 2, 3] as \$item) {$link} @endforeach", 3],
            'behind a condition' => ["@if(false) {$link} @else {$link} @endif", 1],
            'in a tag' => ["<div>{$link}</div>", 1],
            'in a Blade comment' => ["{{-- {$link} --}}", 0],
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
