<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Carousel\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TestCase;
use Illuminate\Support\Collection;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class CarouselTest extends TestCase
{
    #[Override]
    protected function mail(): string
    {
        return <<<'BLADE'
            @php($src = fn (string $color): string => "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='600' height='300'%3E%3Crect width='600' height='300' fill='{$color}'/%3E%3C/svg%3E")

            <x-mjml lang="en">
                <x-mj-body>
                    <x-mj-section padding="0">
                        <x-mj-column>
                            <x-mj-carousel css-class="first">
                                <x-mj-carousel-image css-class="red" :src="$src('red')" />
                                <x-mj-carousel-image css-class="green" :src="$src('green')" />
                                <x-mj-carousel-image css-class="blue" :src="$src('blue')" />
                            </x-mj-carousel>
                            <x-mj-carousel css-class="second" icon-width="20px" tb-width="60px" thumbnails="supported">
                                <x-mj-carousel-image css-class="red" :src="$src('red')" />
                                <x-mj-carousel-image css-class="green" :src="$src('green')" />
                            </x-mj-carousel>
                        </x-mj-column>
                    </x-mj-section>
                </x-mj-body>
            </x-mjml>
            BLADE;
    }

    #[Test]
    #[DataProvider('widths')]
    public function it_only_shows_the_first_image_at_first(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame(['red'], $this->shown($browser, '.first', ['red', 'green', 'blue']));
            $this->assertSame(['red'], $this->shown($browser, '.second', ['red', 'green']));
            $this->assertFalse($this->isShown($browser, '.first input'));
        });
    }

    #[Test]
    #[DataProvider('widths')]
    public function it_goes_through_the_images_with_its_arrows(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            foreach (['green', 'blue', 'red'] as $image) {
                $this->press($browser, '.first', 'next');

                $this->assertSame([$image], $this->shown($browser, '.first', ['red', 'green', 'blue']));
            }

            foreach (['blue', 'green', 'red'] as $image) {
                $this->press($browser, '.first', 'previous');

                $this->assertSame([$image], $this->shown($browser, '.first', ['red', 'green', 'blue']));
            }
        });
    }

    #[Test]
    public function it_leaves_other_carousels_as_they_are(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');
            $this->press($browser, '.second', 'next');

            $this->assertSame(['red'], $this->shown($browser, '.first', ['red', 'green', 'blue']));
            $this->assertSame(['green'], $this->shown($browser, '.second', ['red', 'green']));
        });
    }

    #[Test]
    public function it_selects_an_image_with_its_thumbnail(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $this->assertSame('rgb(204, 204, 204)', $this->borderColor($browser, '.first .red-thumbnail'));

            $browser->click('.first .blue-thumbnail img')->mouseover('.second .mj-carousel-images');

            $this->assertSame(['blue'], $this->shown($browser, '.first', ['red', 'green', 'blue']));
            $this->assertSame('rgb(204, 204, 204)', $this->borderColor($browser, '.first .blue-thumbnail'));
            $this->assertSame('rgba(0, 0, 0, 0)', $this->borderColor($browser, '.first .red-thumbnail'));
            $this->assertCount(1, $browser->driver->getWindowHandles());
        });
    }

    #[Test]
    public function it_shows_an_image_while_its_thumbnail_is_hovered(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/')->mouseover('.first .green-thumbnail');

            $this->assertSame(['green'], $this->shown($browser, '.first', ['red', 'green', 'blue']));
            $this->assertSame('rgb(254, 173, 13)', $this->borderColor($browser, '.first .green-thumbnail'));

            $browser->mouseover('.second .mj-carousel-images');

            $this->assertSame(['red'], $this->shown($browser, '.first', ['red', 'green', 'blue']));
        });
    }

    #[Test]
    public function it_shows_the_first_image_without_its_styles(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 375)->visit('/');
            $browser->script("document.querySelectorAll('style').forEach((style) => style.remove());");

            $this->assertSame(['red'], $this->shown($browser, '.first', ['red', 'green', 'blue']));
            $this->assertFalse($this->isShown($browser, '.first input'));
            $this->assertFalse($this->isShown($browser, '.first .mj-carousel-next-icons'));
            $this->assertTrue($this->isShown($browser, '.first .green-thumbnail'));
            $this->assertFalse($this->isShown($browser, '.second .green-thumbnail'));
        });
    }

    #[Test]
    #[DataProvider('widths')]
    public function it_fills_the_column(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame($width, $this->box($browser, '.first .mj-carousel')['width']);
            $this->assertSame($width - 88, $this->box($browser, '.first .red img')['width']);
            $this->assertSame($width - 40, $this->box($browser, '.second .red img')['width']);
            $this->assertSame($width, $browser->script('return document.documentElement.scrollWidth;')[0]);
        });
    }

    #[Test]
    public function it_shows_the_icons_of_the_package_at_their_size(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $sizes = $browser->script("return [...document.querySelectorAll('.second td[class] img')].map((icon) => icon.naturalWidth);")[0];

            $this->assertSame([192, 192, 192, 192], $sizes);
            $this->assertSame(44, $this->box($browser, '.first .mj-carousel-next-2 img')['width']);
            $this->assertSame(20, $this->box($browser, '.second .mj-carousel-next-2 img')['width']);
        });
    }

    #[Test]
    public function it_shows_the_thumbnails_at_their_size(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $this->assertSame(110, $this->box($browser, '.first .red-thumbnail img')['width']);
            $this->assertSame(60, $this->box($browser, '.second .red-thumbnail img')['width']);
        });
    }

    /**
     * Widths of the screen.
     *
     * @return array<string, array{int}>
     */
    public static function widths(): array
    {
        return [
            'as wide as the email' => [600],
            'phone' => [375],
        ];
    }

    /**
     * Click the arrow that shows in a direction.
     */
    private function press(Browser $browser, string $carousel, string $direction): void
    {
        /** @var int $number */
        $number = $browser->script("return [...document.querySelectorAll('{$carousel} .mj-carousel-{$direction}')].findIndex((icon) => icon.offsetWidth > 0) + 1;")[0];

        $browser->click("{$carousel} .mj-carousel-{$direction}-{$number}");
    }

    /**
     * Classes of the images that show.
     *
     * @param  list<string>  $images
     * @return array<int, string>
     */
    private function shown(Browser $browser, string $carousel, array $images): array
    {
        return Collection::make($images)
            ->filter(fn (string $image): bool => $this->isShown($browser, "{$carousel} .{$image}"))
            ->values()
            ->all();
    }

    /**
     * Whether an element takes up space on the screen.
     */
    private function isShown(Browser $browser, string $selector): bool
    {
        $box = $this->box($browser, $selector);

        return $box['width'] > 0 && $box['height'] > 0;
    }

    /**
     * Color of the border of an element.
     */
    private function borderColor(Browser $browser, string $selector): string
    {
        /** @var string $color */
        $color = $browser->script("return getComputedStyle(document.querySelector('{$selector}')).borderTopColor;")[0];

        return $color;
    }

    /**
     * Size of an element.
     *
     * @return array{width: float|int, height: float|int}
     */
    private function box(Browser $browser, string $selector): array
    {
        /** @var array{width: float|int, height: float|int} $box */
        $box = $browser->script(<<<JS
            const { width, height } = document.querySelector('{$selector}').getBoundingClientRect();

            return { width, height };
            JS)[0];

        return $box;
    }
}
