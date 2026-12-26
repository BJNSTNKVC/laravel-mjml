<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Image\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ImageTest extends TestCase
{
    use ComparesWithMjml;

    #[Test]
    public function it_renders_an_image(): void
    {
        $html = $this->email('<x-mj-image src="https://example.com/photo.jpg" />');

        $this->assertSame(
            '<img alt="" height="auto" src="https://example.com/photo.jpg" style="border:0;display:block;outline:none;text-decoration:none;height:auto;width:100%;font-size:13px;" width="550">',
            $this->image($html),
        );
        $this->assertStringContainsString('style="border-collapse:collapse;border-spacing:0px;"', $html);
        $this->assertStringContainsString('<td style="width:550px;">', $html);
        $this->assertStringNotContainsString('<a', $html);
    }

    #[Test]
    public function it_puts_itself_in_a_cell_of_the_column(): void
    {
        $html = $this->email('<x-mj-image align="right" container-background-color="#fff" css-class="photo" padding="5px" />');

        $this->assertMatchesRegularExpression(
            '~<td\s+align="right"\s+class="photo"\s+style="background:#ffffff;font-size:0px;padding:5px;word-break:break-word;">~',
            $html,
        );
    }

    #[Test]
    public function it_describes_the_image(): void
    {
        $this->assertStringContainsString('alt="John Doe"', $this->image($this->email('<x-mj-image alt="John Doe" />')));
    }

    #[Test]
    public function it_draws_a_border_around_the_image(): void
    {
        $html = $this->email('<x-mj-image border="1px solid #cccccc" border-left="5px solid #cccccc" border-radius="8px" />');

        $this->assertStringContainsString(
            'style="border:1px solid #cccccc;border-left:5px solid #cccccc;border-radius:8px;display:block;',
            $this->image($html),
        );
        $this->assertStringContainsString('width="544"', $this->image($html));
    }

    #[Test]
    #[DataProvider('fluid')]
    public function it_fills_its_column_on_phones(string $attribute, bool $expected): void
    {
        $html = $this->email("<x-mj-image {$attribute} width=\"100px\" />");

        $this->assertSame($expected ? 2 : 0, substr_count($html, 'class="mj-full-width-mobile"'));
    }

    #[Test]
    public function it_sets_the_size_of_the_text_in_its_place(): void
    {
        $this->assertStringContainsString('font-size:20px;', $this->image($this->email('<x-mj-image font-size="20px" />')));
    }

    #[Test]
    #[DataProvider('heights')]
    public function it_takes_its_height(string $height, string $attribute, string $style): void
    {
        $image = $this->image($this->email('<x-mj-image :height="$height" />', ['height' => $height]));

        $this->assertStringStartsWith("<img alt=\"\"{$attribute} style=", $image);
        $this->assertStringContainsString("text-decoration:none;{$style}width:100%;", $image);
    }

    #[Test]
    public function it_links_the_image(): void
    {
        $html = $this->email('<x-mj-image href="https://example.com" name="photo" rel="noopener" title="John Doe" />');

        $this->assertMatchesRegularExpression(
            '~<a href="https://example.com" name="photo" rel="noopener" target="_blank" title="John Doe">\s*<img [^>]*>\s*</a>~',
            $html,
        );
    }

    #[Test]
    public function it_does_not_link_the_image_without_an_address(): void
    {
        $this->assertSame(
            $this->email('<x-mj-image />'),
            $this->email('<x-mj-image href="" name="photo" rel="noopener" target="_self" />'),
        );
    }

    #[Test]
    public function it_limits_its_height(): void
    {
        $this->assertStringContainsString(
            'height:auto;max-height:100px;width:100%;',
            $this->image($this->email('<x-mj-image max-height="100px" />')),
        );
    }

    #[Test]
    public function it_offers_the_image_in_other_sizes(): void
    {
        $image = $this->image($this->email('<x-mj-image sizes="100vw" srcset="photo.jpg 300w, large.jpg 600w" />'));

        $this->assertStringContainsString('sizes="100vw" srcset="photo.jpg 300w, large.jpg 600w"', $image);
    }

    #[Test]
    public function it_opens_the_link_in_a_target(): void
    {
        $this->assertStringContainsString(
            '<a href="https://example.com" target="_self">',
            $this->email('<x-mj-image href="https://example.com" target="_self" />'),
        );
    }

    #[Test]
    public function it_shows_a_title_on_hover(): void
    {
        $this->assertStringContainsString('title="John Doe"', $this->image($this->email('<x-mj-image title="John Doe" />')));
    }

    #[Test]
    public function it_uses_an_image_map(): void
    {
        $this->assertStringContainsString('usemap="#map"', $this->image($this->email('<x-mj-image usemap="#map" />')));
    }

    #[Test]
    public function it_takes_its_width(): void
    {
        $html = $this->email('<x-mj-image width="200px" />');

        $this->assertStringContainsString('<td style="width:200px;">', $html);
        $this->assertStringContainsString('width="200"', $this->image($html));
    }

    #[Test]
    public function it_fits_its_column(): void
    {
        $html = $this->html(<<<'BLADE'
            <x-mjml>
                <x-mj-body>
                    <x-mj-section>
                        <x-mj-column width="25%" padding="0 10px"><x-mj-image width="300px" /></x-mj-column>
                        <x-mj-column width="75%"><x-mj-image padding="0" /></x-mj-column>
                    </x-mj-section>
                </x-mj-body>
            </x-mjml>
            BLADE);

        $this->assertStringContainsString('<td style="width:80px;">', $html);
        $this->assertStringContainsString('<td style="width:450px;">', $html);
    }

    #[Test]
    public function it_adds_the_styles_of_fluid_images_to_the_head_once(): void
    {
        $html = $this->email('<x-mj-image /><x-mj-image fluid-on-mobile="true" />');

        $this->assertMatchesRegularExpression(
            '~<style type="text/css">\s*@media only screen and \(max-width:479px\) \{\s*table\.mj-full-width-mobile \{ width: 100% !important; }\s*td\.mj-full-width-mobile \{ width: auto !important; }\s*}\s*</style>~',
            $html,
        );
        $this->assertSame(1, substr_count($html, 'table.mj-full-width-mobile'));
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
            $this->email('<x-mj-image />'),
            $this->email('<x-mj-image>Lorem ipsum <x-mj-text>Hello John Doe</x-mj-text></x-mj-image>'),
        );
    }

    #[Test]
    public function it_leaves_out_attributes_mjml_does_not_have(): void
    {
        $this->assertSame(
            $this->email('<x-mj-image />'),
            $this->email('<x-mj-image class="custom" full-width="full-width" id="photo" loading="lazy" />'),
        );
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $attributes = [
            'align', 'alt', 'border', 'border-bottom', 'border-left', 'border-radius', 'border-right', 'border-top',
            'container-background-color', 'css-class', 'fluid-on-mobile', 'font-size', 'height', 'href', 'max-height',
            'name', 'padding', 'padding-bottom', 'padding-left', 'padding-right', 'padding-top', 'rel', 'sizes', 'src',
            'srcset', 'target', 'title', 'usemap', 'width',
        ];

        $bound = Collection::make($attributes)
            ->map(fn (string $attribute): string => ":{$attribute}=\"\$value\"")
            ->implode(' ');

        $html = $this->email("<x-mj-image {$bound} />", ['value' => '"><![endif]--><script>']);

        $this->assertStringContainsString('&quot;&gt;&lt;![endif]--&gt;&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('"><![endif]--><', $html);
    }

    /**
     * Ways to write the attribute, and whether the image is fluid.
     *
     * @return array<string, array{string, bool}>
     */
    public static function fluid(): array
    {
        return [
            'not written' => ['', false],
            'true' => ['fluid-on-mobile="true"', true],
            'false' => ['fluid-on-mobile="false"', false],
            'empty' => ['fluid-on-mobile=""', false],
            'without a value' => ['fluid-on-mobile', true],
            'bound to true' => [':fluid-on-mobile="true"', true],
            'bound to false' => [':fluid-on-mobile="false"', false],
        ];
    }

    /**
     * Heights, with the attribute and style they give the image.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function heights(): array
    {
        return [
            'automatic' => ['auto', ' height="auto"', 'height:auto;'],
            'pixels' => ['100px', ' height="100"', 'height:100px;'],
            'zero' => ['0', ' height="0"', 'height:0;'],
            'no number' => ['tall', '', 'height:tall;'],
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
            'widths and heights' => ['sizes'],
            'columns that take up part of the email' => ['columns'],
            'links' => ['link'],
            'as wide as the column on phones' => ['fluid'],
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
     * Tag of the first image in an email.
     */
    private function image(string $html): string
    {
        preg_match('~<img [^>]*>~', $html, $matches);

        return $matches[0] ?? '';
    }
}
