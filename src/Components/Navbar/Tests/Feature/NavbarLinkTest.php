<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Navbar\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class NavbarLinkTest extends TestCase
{
    #[Test]
    public function it_renders_a_link(): void
    {
        $this->assertMatchesRegularExpression(
            '~<a class="mj-link" href="https://example\.com" style="display:inline-block;color:#000000;font-family:Ubuntu, Helvetica, Arial, sans-serif;font-size:13px;font-weight:normal;line-height:22px;text-decoration:none;text-transform:uppercase;padding:15px 10px;" target="_blank">\s*Hello John Doe\s*</a>~',
            $this->email('<x-mj-navbar-link href="https://example.com">Hello John Doe</x-mj-navbar-link>'),
        );
    }

    #[Test]
    public function it_keeps_the_contents_blade_rendered(): void
    {
        $html = $this->email('<x-mj-navbar-link><b>Hello</b> {{ $name }}</x-mj-navbar-link>', ['name' => '<i>John Doe</i>']);

        $this->assertMatchesRegularExpression('~>\s*<b>Hello</b> &lt;i&gt;John Doe&lt;/i&gt;\s*</a>~', $html);
    }

    #[Test]
    #[DataProvider('styles')]
    public function it_styles_the_link(string $attribute, string $value, string $style): void
    {
        $styles = Str::match('~<a [^>]*style="([^"]*)"~', $this->email("<x-mj-navbar-link {$attribute}=\"{$value}\">Shop</x-mj-navbar-link>"));

        $this->assertStringContainsString($style, $styles);
    }

    #[Test]
    public function it_adds_its_classes_to_the_link_and_the_outlook_cell(): void
    {
        $html = $this->email('<x-mj-navbar-link css-class="link last">Shop</x-mj-navbar-link>');

        $this->assertStringContainsString('<a class="mj-link link last" ', $html);
        $this->assertStringContainsString('<td class="link-outlook last-outlook" ', $html);
    }

    #[Test]
    public function it_loads_its_font(): void
    {
        $this->assertStringContainsString(
            'https://fonts.googleapis.com/css?family=Lato',
            $this->email('<x-mj-navbar-link font-family="Lato, Arial">Shop</x-mj-navbar-link>'),
        );
    }

    #[Test]
    #[DataProvider('navbars')]
    public function it_links_nowhere_without_an_address(string $attributes): void
    {
        $html = $this->html("<x-mjml><x-mj-body><x-mj-section><x-mj-column><x-mj-navbar {$attributes}><x-mj-navbar-link>Shop</x-mj-navbar-link></x-mj-navbar></x-mj-column></x-mj-section></x-mj-body></x-mjml>");

        $this->assertStringContainsString('<a class="mj-link" style="', $html);
    }

    #[Test]
    public function it_describes_the_link(): void
    {
        $this->assertMatchesRegularExpression(
            '~<a class="mj-link" href="/shop" name="shop" rel="noopener" style="[^"]*" target="_self">~',
            $this->email('<x-mj-navbar-link href="/shop" name="shop" rel="noopener" target="_self">Shop</x-mj-navbar-link>'),
        );
    }

    #[Test]
    public function it_gives_the_outlook_cell_the_same_padding(): void
    {
        $padding = 'padding:1px;padding-top:2px;padding-left:3px;padding-right:4px;padding-bottom:5px;';

        $html = $this->email('<x-mj-navbar-link padding="1px" padding-bottom="5px" padding-left="3px" padding-right="4px" padding-top="2px">Shop</x-mj-navbar-link>');

        $this->assertStringContainsString("<td style=\"{$padding}\"><![endif]-->", $html);
        $this->assertStringContainsString("text-transform:uppercase;{$padding}\" target=", $html);
    }

    #[Test]
    public function it_leaves_out_unknown_attributes(): void
    {
        $this->assertSame(
            $this->email('<x-mj-navbar-link>Shop</x-mj-navbar-link>'),
            $this->email('<x-mj-navbar-link class="custom" id="shop" title="Shop">Shop</x-mj-navbar-link>'),
        );
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $attributes = [
            'color', 'css-class', 'font-family', 'font-size', 'font-style', 'font-weight', 'href', 'letter-spacing',
            'line-height', 'name', 'padding', 'padding-bottom', 'padding-left', 'padding-right', 'padding-top', 'rel',
            'target', 'text-decoration', 'text-transform',
        ];

        $bound = Collection::make($attributes)
            ->map(fn (string $attribute): string => ":{$attribute}=\"\$value\"")
            ->implode(' ');

        $html = $this->email("<x-mj-navbar-link {$bound}>Shop</x-mj-navbar-link>", ['value' => '"><![endif]--><script>']);

        $this->assertStringContainsString('&quot;&gt;&lt;![endif]--&gt;&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('"><![endif]--><script', $html);
    }

    /**
     * Attributes of a link, with the style they give it.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function styles(): array
    {
        return [
            'color' => ['color', '#f00', ';color:#ff0000;'],
            'font family' => ['font-family', 'Arial, sans-serif', ';font-family:Arial, sans-serif;'],
            'font size' => ['font-size', '20px', ';font-size:20px;'],
            'font style' => ['font-style', 'italic', ';font-style:italic;'],
            'font weight' => ['font-weight', '700', ';font-weight:700;'],
            'letter spacing' => ['letter-spacing', '-0.5px', ';letter-spacing:-0.5px;'],
            'line height' => ['line-height', '30px', ';line-height:30px;'],
            'text decoration' => ['text-decoration', 'underline', ';text-decoration:underline;'],
            'text transform' => ['text-transform', 'none', ';text-transform:none;'],
        ];
    }

    /**
     * Attributes of the navbar around a link.
     *
     * @return array<string, array{string}>
     */
    public static function navbars(): array
    {
        return [
            'none' => [''],
            'base address' => ['base-url="https://example.com"'],
        ];
    }

    /**
     * Render an email with the given links.
     *
     * @param  array<string, mixed>  $data
     */
    private function email(string $contents, array $data = []): string
    {
        return $this->html("<x-mjml><x-mj-body><x-mj-section><x-mj-column><x-mj-navbar>{$contents}</x-mj-navbar></x-mj-column></x-mj-section></x-mj-body></x-mjml>", $data);
    }
}
