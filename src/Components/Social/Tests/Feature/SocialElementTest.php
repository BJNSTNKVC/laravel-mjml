<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Social\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class SocialElementTest extends TestCase
{
    #[Test]
    public function it_renders_a_network(): void
    {
        $html = $this->email('<x-mj-social-element href="https://example.com" name="facebook-noshare">Hello John Doe</x-mj-social-element>');

        $this->assertStringContainsString('style="background:#3b5998;border-radius:3px;width:20px;"', $html);
        $this->assertMatchesRegularExpression(
            '~<a href="https://example\.com" target="_blank">\s*<img alt="" src="http://localhost/vendor/mjml/social/facebook\.png" style="border:0;border-radius:3px;display:block;" width="20">\s*</a>~',
            $html,
        );
        $this->assertMatchesRegularExpression(
            '~<a href="https://example\.com" target="_blank" style="color:#333333;font-size:13px;font-family:Ubuntu, Helvetica, Arial, sans-serif;line-height:22px;text-decoration:none;">\s*Hello John Doe\s*</a>~',
            $html,
        );
    }

    #[Test]
    public function it_keeps_the_contents_blade_rendered(): void
    {
        $html = $this->email('<x-mj-social-element><b>Hello</b> {{ $name }}</x-mj-social-element>', ['name' => '<i>John Doe</i>']);

        $this->assertMatchesRegularExpression('~>\s*<b>Hello</b> &lt;i&gt;John Doe&lt;/i&gt;\s*</span>~', $html);
    }

    #[Test]
    public function it_goes_without_text(): void
    {
        $html = $this->email('<x-mj-social-element name="x"> </x-mj-social-element>');

        $this->assertStringContainsString('<img ', $html);
        $this->assertStringNotContainsString('<span', $html);
        $this->assertStringNotContainsString('text-align:left;"', $this->after('<img ', $html));
    }

    #[Test]
    public function it_shares_the_address(): void
    {
        $html = $this->email('<x-mj-social-element href="https://example.com" name="linkedin">Lorem ipsum</x-mj-social-element>');

        $link = 'href="https://www.linkedin.com/shareArticle?mini=true&amp;url=https://example.com&amp;title=&amp;summary=&amp;source="';

        $this->assertSame(2, substr_count($html, $link));
    }

    #[Test]
    #[DataProvider('unlinked')]
    public function it_links_nowhere_without_an_address(string $attributes): void
    {
        $html = $this->email("<x-mj-social-element {$attributes}>Lorem ipsum</x-mj-social-element>");

        $this->assertStringNotContainsString('<a ', $html);
        $this->assertMatchesRegularExpression('~<span style="[^"]*">\s*Lorem ipsum\s*</span>~', $html);
    }

    #[Test]
    public function it_accepts_other_networks(): void
    {
        $html = $this->email('<x-mj-social-element background-color="#1d3557" href="https://example.com" name="freddie" src="https://example.com/icon.png" />');

        $this->assertStringContainsString('background:#1d3557;', $html);
        $this->assertStringContainsString('src="https://example.com/icon.png"', $html);
        $this->assertStringContainsString('href="https://example.com"', $html);
    }

    #[Test]
    public function it_has_no_icon_or_color_for_an_unknown_network(): void
    {
        $html = $this->email('<x-mj-social-element name="freddie" />');

        $this->assertStringNotContainsString('src=', $html);
        $this->assertStringNotContainsString('background:', $html);
    }

    #[Test]
    public function it_loads_the_icon_from_the_address_of_the_assets(): void
    {
        URL::useAssetOrigin('https://cdn.example.com');

        $this->assertStringContainsString(
            'src="https://cdn.example.com/vendor/mjml/social/web.png"',
            $this->email('<x-mj-social-element name="web" />'),
        );
    }

    #[Test]
    public function it_puts_the_icon_behind_the_text(): void
    {
        $html = $this->email('<x-mj-social-element icon-position="right" name="x">Lorem ipsum</x-mj-social-element>');

        $this->assertStringContainsString('<img ', $this->after('Lorem ipsum', $html));
    }

    #[Test]
    #[DataProvider('sizes')]
    public function it_sizes_the_icon(string $attributes, string $styles, ?string $width): void
    {
        $html = $this->email("<x-mj-social-element {$attributes} name=\"x\" />");

        preg_match('~<img [^>]*width="([^"]*)"~', $html, $matches);

        $this->assertStringContainsString("font-size:0;{$styles}", $html);
        $this->assertSame($width, $matches[1] ?? null);
    }

    #[Test]
    public function it_describes_the_link_and_the_icon(): void
    {
        $html = $this->email('<x-mj-social-element alt="John Doe" href="https://example.com" name="web" rel="noopener" sizes="20px" srcset="https://example.com/large.png 2x" target="_self" title="Jane Doe">Lorem ipsum</x-mj-social-element>');

        $this->assertSame(2, substr_count($html, '<a href="https://example.com" rel="noopener" target="_self"'));
        $this->assertStringContainsString('<img alt="John Doe" title="Jane Doe" ', $html);
        $this->assertStringContainsString(' sizes="20px" srcset="https://example.com/large.png 2x">', $html);
    }

    #[Test]
    public function it_leaves_out_unknown_attributes(): void
    {
        $this->assertSame(
            $this->email('<x-mj-social-element name="x" />'),
            $this->email('<x-mj-social-element class="custom" id="network" name="x" />'),
        );
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $attributes = [
            'align', 'alt', 'background-color', 'border', 'border-radius', 'color', 'css-class', 'font-family',
            'font-size', 'font-style', 'font-weight', 'href', 'icon-height', 'icon-padding', 'icon-size', 'line-height',
            'padding', 'padding-bottom', 'padding-left', 'padding-right', 'padding-top', 'rel', 'sizes', 'src',
            'srcset', 'target', 'text-decoration', 'text-padding', 'title', 'vertical-align',
        ];

        $bound = Collection::make($attributes)
            ->map(fn (string $attribute): string => ":{$attribute}=\"\$value\"")
            ->implode(' ');

        foreach (['', 'facebook', 'web'] as $name) {
            $html = $this->email("<x-mj-social-element {$bound} name=\"{$name}\">Lorem ipsum</x-mj-social-element>", ['value' => '"><script>']);

            $this->assertStringContainsString('&quot;&gt;&lt;script&gt;', $html);
            $this->assertStringNotContainsString('<script>', $html);
        }
    }

    /**
     * Attributes of networks without an address.
     *
     * @return array<string, array{string}>
     */
    public static function unlinked(): array
    {
        return [
            'not written' => ['name="facebook"'],
            'empty' => ['href="" name="facebook"'],
            'with a target' => ['name="web" target="_self"'],
        ];
    }

    /**
     * Attributes of a network, with the styles and width of its icon.
     *
     * @return array<string, array{string, string, string|null}>
     */
    public static function sizes(): array
    {
        return [
            'none' => ['', 'height:20px;vertical-align:middle;width:20px;', '20'],
            'size' => ['icon-size="48px"', 'height:48px;vertical-align:middle;width:48px;', '48'],
            'size and height' => ['icon-height="30px" icon-size="48px"', 'height:30px;vertical-align:middle;width:48px;', '48'],
            'empty height' => ['icon-height="" icon-size="48px"', 'height:48px;vertical-align:middle;width:48px;', '48'],
            'not a number' => ['icon-size="auto"', 'height:auto;vertical-align:middle;width:auto;', null],
            'empty size' => ['icon-size=""', 'vertical-align:middle;', null],
        ];
    }

    /**
     * Render an email with the given networks.
     *
     * @param  array<string, mixed>  $data
     */
    private function email(string $contents, array $data = []): string
    {
        return $this->html("<x-mjml><x-mj-body><x-mj-section><x-mj-column><x-mj-social>{$contents}</x-mj-social></x-mj-column></x-mj-section></x-mj-body></x-mjml>", $data);
    }

    /**
     * Part of an email after a text.
     */
    private function after(string $text, string $html): string
    {
        $position = (int) strpos($html, $text);

        return substr($html, $position);
    }
}
