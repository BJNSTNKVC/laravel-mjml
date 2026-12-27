<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Carousel\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class CarouselImageTest extends TestCase
{
    #[Test]
    public function it_hides_every_image_but_the_first(): void
    {
        $html = $this->email('<x-mj-carousel-image src="/one.jpg" /><x-mj-carousel-image src="/two.jpg" />');

        $this->assertStringContainsString('<div class="mj-carousel-image mj-carousel-image-1"><img alt="" border="0" src="/one.jpg" style="border-radius:6px;display:block;width:600px;max-width:100%;height:auto;" width="600">', $html);
        $this->assertStringContainsString('<div class="mj-carousel-image mj-carousel-image-2" style="display:none;mso-hide:all;"><img alt="" border="0" src="/two.jpg" ', $html);
    }

    #[Test]
    public function it_is_as_wide_as_its_column(): void
    {
        $html = $this->email('<x-mj-carousel-image src="/one.jpg" />', column: 'padding="10px" width="33.33%"');

        $this->assertStringContainsString('width:179.98px;max-width:100%;height:auto;" width="179">', $html);
    }

    #[Test]
    public function it_describes_the_image_and_its_thumbnail(): void
    {
        $html = $this->email('<x-mj-carousel-image alt="John &amp; Jane Doe" src="/one.jpg" title="Lorem ipsum" />');

        $this->assertMatchesRegularExpression('~<img alt="John &amp; Jane Doe" border="0" src="/one.jpg" [^>]* title="Lorem ipsum" ~', $html);
        $this->assertStringContainsString('><img alt="John &amp; Jane Doe" src="/one.jpg" style="display:block;width:100%;height:auto;" width="110">', $html);
    }

    #[Test]
    public function it_links_the_image(): void
    {
        $html = $this->email('<x-mj-carousel-image href="https://example.com?a=1&amp;b=2" rel="noopener" src="/one.jpg" target="_self" />');

        $this->assertStringContainsString('<a href="https://example.com?a=1&amp;b=2" rel="noopener" target="_blank"><img alt="" border="0" src="/one.jpg" ', $html);
    }

    #[Test]
    #[DataProvider('unlinked')]
    public function it_has_no_link_without_an_address(string $attributes): void
    {
        $this->assertStringNotContainsString('target="_blank"><img', $this->email("<x-mj-carousel-image {$attributes} src=\"/one.jpg\" />"));
    }

    #[Test]
    public function it_selects_the_image_with_its_thumbnail(): void
    {
        $this->assertMatchesRegularExpression(
            '~<a class="mj-carousel-thumbnail mj-carousel-([0-9a-f]{16})-thumbnail mj-carousel-\1-thumbnail-1 photo-thumbnail first-thumbnail" href="#1" style="[^"]*" target="_self"><label for="mj-carousel-\1-radio-1"><img alt="" src="/small.jpg" ~',
            $this->email('<x-mj-carousel-image css-class="photo first" src="/one.jpg" target="_self" thumbnails-src="/small.jpg" />'),
        );
    }

    #[Test]
    public function it_puts_its_classes_on_the_image(): void
    {
        $this->assertStringContainsString(
            '<div class="mj-carousel-image mj-carousel-image-1 photo first">',
            $this->email('<x-mj-carousel-image css-class="photo first" src="/one.jpg" />'),
        );
    }

    #[Test]
    public function it_leaves_out_the_width_of_a_thumbnail_without_a_number(): void
    {
        $this->assertStringContainsString(
            'src="/one.jpg" style="display:block;width:100%;height:auto;"></label>',
            $this->email('<x-mj-carousel-image src="/one.jpg" tb-width="auto" />'),
        );
    }

    #[Test]
    public function it_shows_outside_of_a_carousel(): void
    {
        $html = $this->html('<x-mjml><x-mj-body><x-mj-section><x-mj-column><x-mj-carousel-image src="/one.jpg" /></x-mj-column></x-mj-section></x-mj-body></x-mjml>');

        $this->assertMatchesRegularExpression('~<div class="mj-carousel-image mj-carousel-image-1"\s*>\s*<img alt="" border="0" src="/one.jpg" ~', $html);
    }

    #[Test]
    public function it_leaves_out_its_contents(): void
    {
        $this->assertSame(
            $this->withoutIds($this->email('<x-mj-carousel-image src="/one.jpg" />')),
            $this->withoutIds($this->email('<x-mj-carousel-image src="/one.jpg">Lorem ipsum</x-mj-carousel-image>')),
        );
    }

    #[Test]
    public function it_leaves_out_unknown_attributes(): void
    {
        $this->assertSame(
            $this->withoutIds($this->email('<x-mj-carousel-image src="/one.jpg" />')),
            $this->withoutIds($this->email('<x-mj-carousel-image class="custom" id="photo" src="/one.jpg" thumbnails="supported" width="50px" />')),
        );
    }

    #[Test]
    public function it_is_allowed_in_a_carousel(): void
    {
        Config::set('mjml.validation', 'strict');

        $this->assertStringContainsString('src="/one.jpg"', $this->email('<x-mj-carousel-image src="/one.jpg" />'));
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $attributes = [
            'alt', 'border-radius', 'css-class', 'href', 'rel', 'src', 'target', 'tb-border', 'tb-border-radius',
            'tb-width', 'thumbnails-src', 'title',
        ];

        $bound = Collection::make($attributes)
            ->map(fn (string $attribute): string => ":{$attribute}=\"\$value\"")
            ->implode(' ');

        $html = $this->email("<x-mj-carousel-image {$bound} />", ['value' => '"><![endif]--><script>']);

        $this->assertStringContainsString('&quot;&gt;&lt;![endif]--&gt;&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('"><![endif]--><', $html);
    }

    /**
     * Attributes that don't link the image.
     *
     * @return array<string, array{string}>
     */
    public static function unlinked(): array
    {
        return [
            'none' => [''],
            'empty' => ['href=""'],
            'only a relationship' => ['rel="noopener"'],
        ];
    }

    /**
     * Render an email with the given contents in a carousel.
     *
     * @param  array<string, mixed>  $data
     */
    private function email(string $contents, array $data = [], string $column = ''): string
    {
        return $this->html("<x-mjml><x-mj-body><x-mj-section><x-mj-column {$column}><x-mj-carousel>{$contents}</x-mj-carousel></x-mj-column></x-mj-section></x-mj-body></x-mjml>", $data);
    }

    /**
     * Replace the random names of carousels.
     */
    private function withoutIds(string $html): string
    {
        return (string) Str::replaceMatches('~[0-9a-f]{16}~', 'id', $html);
    }
}
