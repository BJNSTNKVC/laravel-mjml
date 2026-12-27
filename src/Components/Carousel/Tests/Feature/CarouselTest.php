<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Carousel\Tests\Feature;

use Bjnstnkvc\Mjml\Tests\Concerns\ComparesWithMjml;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class CarouselTest extends TestCase
{
    use ComparesWithMjml;

    /**
     * Addresses of MJML's icons, with those of the package.
     */
    private const array ICONS = [
        'https://i.imgur.com/xTh3hln.png' => 'http://localhost/vendor/mjml/carousel/previous.png',
        'https://i.imgur.com/os7o9kz.png' => 'http://localhost/vendor/mjml/carousel/next.png',
    ];

    #[Test]
    public function it_gives_each_image_a_radio_button(): void
    {
        $html = $this->email($this->carousel());

        $this->assertMatchesRegularExpression(
            '~<input checked="checked" class="mj-carousel-radio mj-carousel-([0-9a-f]{16})-radio mj-carousel-\1-radio-1" id="mj-carousel-\1-radio-1" name="mj-carousel-radio-\1" style="display:none;mso-hide:all;" type="radio">~',
            $html,
        );
        $this->assertSame(2, Str::substrCount($html, 'type="radio"'));
        $this->assertSame(1, Str::substrCount($html, 'checked="checked"'));
    }

    #[Test]
    public function it_puts_itself_in_a_cell_of_the_column(): void
    {
        $html = $this->email('<x-mj-carousel align="right" container-background-color="#fff" css-class="photos" padding="5px" />');

        $this->assertMatchesRegularExpression(
            '~<td\s+align="right"\s+class="photos"\s+style="background:#ffffff;font-size:0px;padding:5px;word-break:break-word;">~',
            $html,
        );
    }

    #[Test]
    #[DataProvider('shared')]
    public function it_passes_an_attribute_on_to_its_images(string $attribute, string $value, string $markup): void
    {
        $this->assertStringNotContainsString($markup, $this->email($this->carousel()));
        $this->assertStringContainsString($markup, $this->email($this->carousel("{$attribute}=\"{$value}\"")));
    }

    #[Test]
    #[DataProvider('shared')]
    public function it_lets_an_image_set_its_own_attribute(string $attribute, string $value, string $markup): void
    {
        $html = $this->email($this->carousel("{$attribute}=\"other\"", "{$attribute}=\"{$value}\""));

        $this->assertStringContainsString($markup, $html);
    }

    #[Test]
    #[DataProvider('thumbnails')]
    public function it_shows_thumbnails(string $attributes, int $count, string $display): void
    {
        $displays = Str::matchAll('~<a class="mj-carousel-thumbnail [^>]*;display:([a-z-]+);~', $this->email($this->carousel($attributes)));

        $this->assertSame(array_fill(0, $count, $display), $displays->all());
    }

    #[Test]
    public function it_has_icons_of_its_own(): void
    {
        $html = $this->email($this->carousel());

        $this->assertSame(2, Str::substrCount($html, '<img alt="previous" src="http://localhost/vendor/mjml/carousel/previous.png" '));
        $this->assertSame(2, Str::substrCount($html, '<img alt="next" src="http://localhost/vendor/mjml/carousel/next.png" '));
    }

    #[Test]
    public function it_changes_the_icons(): void
    {
        $html = $this->email($this->carousel('icon-width="20px" left-icon="/left.png" right-icon="/right.png"'));

        $this->assertSame(2, Str::substrCount($html, 'src="/left.png" style="display:block;width:20px;height:auto;" width="20"'));
        $this->assertSame(2, Str::substrCount($html, 'src="/right.png" style="display:block;width:20px;height:auto;" width="20"'));
        $this->assertStringContainsString('-icons-cell { display: table-cell !important; width: 20px !important; }', $html);
    }

    #[Test]
    public function it_leaves_out_the_width_of_the_icons_without_a_number(): void
    {
        $this->assertStringContainsString(
            'style="display:block;width:auto;height:auto;">',
            $this->email($this->carousel('icon-width="auto"')),
        );
    }

    #[Test]
    #[DataProvider('colors')]
    public function it_colors_the_border_of_the_thumbnails(string $attribute, string $rule): void
    {
        $this->assertMatchesRegularExpression($rule, $this->email($this->carousel("{$attribute}=\"#f00\"")));
    }

    #[Test]
    public function it_starts_over_after_the_last_image(): void
    {
        $html = $this->email($this->carousel());

        $this->assertMatchesRegularExpression('~-radio-1:checked \+ \* \+ \.mj-carousel-content \.mj-carousel-next-2, \S+-radio-2:checked \+ \.mj-carousel-content \.mj-carousel-next-1,~', $html);
        $this->assertMatchesRegularExpression('~-radio-1:checked \+ \* \+ \.mj-carousel-content \.mj-carousel-previous-2, \S+-radio-2:checked \+ \.mj-carousel-content \.mj-carousel-previous-1 \{~', $html);
    }

    #[Test]
    public function it_works_apart_from_other_carousels(): void
    {
        $html = $this->email($this->carousel().$this->carousel());

        $radios = Str::matchAll('~name="mj-carousel-radio-([^"]+)"~', $html);
        $styles = Str::matchAll('~\.mj-carousel-([0-9a-f]{16})-icons-cell \{ display: table-cell~', $html);
        $ids = $radios->unique()->values();

        $this->assertCount(4, $radios);
        $this->assertCount(2, $ids);
        $this->assertSame($ids->all(), $styles->all());
    }

    #[Test]
    public function it_only_shows_the_first_image_in_classic_outlook(): void
    {
        $this->assertMatchesRegularExpression(
            '~<!--<!\[endif]-->\s*<!--\[if mso]><div class="mj-carousel-image mj-carousel-image-1"><img alt="" border="0" src="/one.jpg" [^>]*></div><!\[endif]-->~',
            $this->email($this->carousel()),
        );
    }

    #[Test]
    #[DataProvider('unsafe')]
    public function it_keeps_a_value_out_of_the_styles_that_would_end_them(string $attribute): void
    {
        $html = $this->email($this->carousel(":{$attribute}=\"\$value\""), ['value' => 'red; } </style><script>']);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('red; }', $html);
    }

    #[Test]
    #[DataProvider('fixtures')]
    public function it_matches_the_official_output(string $fixture): void
    {
        $path = __DIR__."/../Fixtures/{$fixture}";
        $official = (string) file_get_contents("{$path}.html");

        $this->assertSameMarkup(
            Str::swap(self::ICONS, $official),
            $this->html((string) file_get_contents("{$path}.mjml")),
        );
    }

    #[Test]
    #[DataProvider('others')]
    public function it_leaves_out_everything_but_images(string $contents): void
    {
        $image = '<x-mj-carousel-image src="/one.jpg" />';
        $expected = $this->email("<x-mj-carousel>{$image}{$image}</x-mj-carousel>");
        $actual = $this->email("<x-mj-carousel>{$contents}{$image}{$contents}{$image}</x-mj-carousel>");

        $this->assertSame($this->withoutIds($expected), $this->withoutIds($actual));
    }

    #[Test]
    public function it_leaves_out_unknown_attributes(): void
    {
        $this->assertSame(
            $this->withoutIds($this->email('<x-mj-carousel />')),
            $this->withoutIds($this->email('<x-mj-carousel class="custom" color="#ff0000" id="photos" />')),
        );
    }

    #[Test]
    #[DataProvider('templates')]
    public function it_renders_images_written_with_blade(string $contents, int $count): void
    {
        $html = $this->email("<x-mj-carousel>{$contents}</x-mj-carousel>");

        $this->assertSame($count, Str::substrCount($html, 'type="radio"'));
        $this->assertStringNotContainsString('mj-placeholder', $html);
    }

    #[Test]
    public function it_escapes_its_attributes(): void
    {
        $attributes = [
            'align', 'border-radius', 'container-background-color', 'css-class', 'icon-width', 'left-icon', 'padding',
            'padding-bottom', 'padding-left', 'padding-right', 'padding-top', 'right-icon', 'tb-border',
            'tb-border-radius', 'tb-hover-border-color', 'tb-selected-border-color', 'tb-width',
        ];

        $bound = Collection::make($attributes)
            ->map(fn (string $attribute): string => ":{$attribute}=\"\$value\"")
            ->implode(' ');

        $html = $this->email($this->carousel($bound), ['value' => '"><![endif]--><script>']);

        $this->assertStringContainsString('&quot;&gt;&lt;![endif]--&gt;&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('"><![endif]--><', $html);
    }

    /**
     * Attributes for the images, with the markup they give them.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function shared(): array
    {
        return [
            'border radius' => ['border-radius', '9px', 'style="border-radius:9px;display:block;width:600px;'],
            'thumbnail border' => ['tb-border', '1px solid #ff0000', 'style="border:1px solid #ff0000;border-radius:6px;'],
            'thumbnail border radius' => ['tb-border-radius', '9px', 'style="border:2px solid transparent;border-radius:9px;'],
            'thumbnail width' => ['tb-width', '80px', 'overflow:hidden;width:80px;"'],
        ];
    }

    /**
     * Attributes, the number of thumbnails and how they show.
     *
     * @return array<string, array{string, int, string}>
     */
    public static function thumbnails(): array
    {
        return [
            'by default' => ['', 2, 'inline-block'],
            'everywhere' => ['thumbnails="visible"', 2, 'inline-block'],
            'where they work' => ['thumbnails="supported"', 2, 'none'],
            'nowhere' => ['thumbnails="hidden"', 0, ''],
            'another value' => ['thumbnails="none"', 0, ''],
        ];
    }

    /**
     * Attributes with a color, and the rule it goes in.
     *
     * @return array<string, array{string, string}>
     */
    public static function colors(): array
    {
        return [
            'on hover' => ['tb-hover-border-color', '~\.mj-carousel-thumbnail:hover \{ border-color: #ff0000 !important; }~'],
            'when selected' => ['tb-selected-border-color', '~-radio-2:checked \+ \.mj-carousel-content \.mj-carousel-[0-9a-f]{16}-thumbnail-2 \{ border-color: #ff0000 !important; }~'],
        ];
    }

    /**
     * Attributes that go in the styles of the head.
     *
     * @return array<string, array{string}>
     */
    public static function unsafe(): array
    {
        return [
            'icon width' => ['icon-width'],
            'hover color' => ['tb-hover-border-color'],
            'selected color' => ['tb-selected-border-color'],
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
            'thumbnails, and sizes in percent' => ['thumbnails'],
            'one image, none and many' => ['amounts'],
            'columns, a border and a hero' => ['widths'],
            'attributes set in the head and passed on' => ['inherited'],
            'empty attributes' => ['empty'],
            'text, tags and entities' => ['contents'],
        ];
    }

    /**
     * Contents that aren't images.
     *
     * @return array<string, array{string}>
     */
    public static function others(): array
    {
        return [
            'text' => ['Lorem ipsum'],
            'tag' => ['<p>Lorem ipsum</p>'],
            'comment' => ['<!-- Lorem ipsum -->'],
            'raw contents' => ['<x-mj-raw>Lorem ipsum</x-mj-raw>'],
        ];
    }

    /**
     * Contents of the component and the number of images rendered.
     *
     * @return array<string, array{string, int}>
     */
    public static function templates(): array
    {
        $image = '<x-mj-carousel-image src="/one.jpg" />';

        return [
            'in a loop' => ["@foreach([1, 2, 3] as \$item) {$image} @endforeach", 3],
            'behind a condition' => ["@if(false) {$image} @else {$image} @endif", 1],
            'in a tag' => ["<div>{$image}</div>", 1],
            'in a Blade comment' => ["{{-- {$image} --}}", 0],
        ];
    }

    /**
     * Markup of a carousel with two images.
     */
    private function carousel(string $attributes = '', string $image = ''): string
    {
        return <<<BLADE
            <x-mj-carousel {$attributes}>
                <x-mj-carousel-image src="/one.jpg" {$image} />
                <x-mj-carousel-image src="/two.jpg" {$image} />
            </x-mj-carousel>
            BLADE;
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
     * Replace the random names of carousels.
     */
    private function withoutIds(string $html): string
    {
        return (string) Str::replaceMatches('~[0-9a-f]{16}~', 'id', $html);
    }
}
