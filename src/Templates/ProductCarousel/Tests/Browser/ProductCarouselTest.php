<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\ProductCarousel\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Illuminate\Support\Collection;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ProductCarouselTest extends TemplateTestCase
{
    protected function template(): string
    {
        return 'product-carousel';
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_shows_the_product_in_the_color_of_the_thumbnail(int $screen): void
    {
        $this->browse(function (Browser $browser) use ($screen): void {
            $this->viewport($browser, $screen)->visit('/');

            $this->assertSame(['bike-blue.png'], $this->shown($browser));

            foreach (['red', 'white', 'green', 'orange', 'yellow', 'blue'] as $color) {
                $browser->click("img[src*=\"color-{$color}\"]");

                $this->assertSame(["bike-{$color}.png"], $this->shown($browser));
            }
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_goes_to_the_next_color_with_the_arrow(int $screen): void
    {
        $this->browse(function (Browser $browser) use ($screen): void {
            $this->viewport($browser, $screen)->visit('/');

            $browser->click('.mj-carousel-next-2');

            $this->assertSame(['bike-green.png'], $this->shown($browser));

            $browser->click('.mj-carousel-previous-1');

            $this->assertSame(['bike-blue.png'], $this->shown($browser));
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_keeps_the_thumbnails_on_one_row(int $screen): void
    {
        $this->browse(function (Browser $browser) use ($screen): void {
            $this->viewport($browser, $screen)->visit('/');

            $rows = Collection::make($this->places($browser, '.mj-carousel-thumbnail'))->pluck(1)->unique()->all();

            $this->assertSame([0], $rows);
        });
    }

    #[Test]
    public function it_hides_the_thumbnails_on_phones_without_style_tags(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 360)->visit('/');

            $this->assertSame([6, 0], $browser->script(<<<'JS'
                const thumbnails = [...document.querySelectorAll('.mj-carousel-thumbnail')];
                const shown = () => thumbnails.filter((thumbnail) => thumbnail.offsetWidth > 0).length;
                const before = shown();

                document.querySelectorAll('style').forEach((style) => style.remove());

                return [before, shown()];
                JS)[0]);
        });
    }

    #[Test]
    public function it_fits_the_product_on_phones_that_ignore_the_largest_width_of_images(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 360)->visit('/');

            $this->assertSame([360, 360], $browser->script(<<<'JS'
                document.querySelectorAll('style').forEach((style) => style.remove());
                document.querySelectorAll('img').forEach((image) => image.style.maxWidth = '');
                document.body.style.margin = 0;

                return [document.querySelector('.mj-carousel-image img').offsetWidth, document.documentElement.scrollWidth];
                JS)[0]);
        });
    }

    #[Test]
    #[DataProvider('products')]
    public function it_shows_the_product_between_the_arrows(int $screen, int $width): void
    {
        $this->browse(function (Browser $browser) use ($screen, $width): void {
            $this->viewport($browser, $screen)->visit('/');

            $this->assertSame($width, $browser->script("return document.querySelector('.mj-carousel-image img').offsetWidth;")[0]);
        });
    }

    #[Test]
    #[DataProvider('events')]
    public function it_shows_the_event_next_to_its_picture(int $screen, int $width, int $left, bool $row): void
    {
        $this->browse(function (Browser $browser) use ($screen, $width, $left, $row): void {
            $this->viewport($browser, $screen)->visit('/');

            $this->assertSame([$width, $left, $row], $browser->script(<<<'JS'
                const image = document.querySelector('img[src*="ride"]');
                const column = image.closest('.mj-outlook-group-fix');
                const picture = image.getBoundingClientRect();
                const text = column.nextElementSibling.getBoundingClientRect();

                return [Math.round(picture.width), Math.round(text.left), text.top < picture.bottom];
                JS)[0]);
        });
    }

    /**
     * @param  list<array{int, int}>  $places
     */
    #[Test]
    #[DataProvider('buttons')]
    public function it_stacks_the_buttons_of_other_products_on_phones(int $screen, array $places): void
    {
        $this->browse(function (Browser $browser) use ($screen, $places): void {
            $this->viewport($browser, $screen)->visit('/');

            $this->assertSame($places, $this->places($browser, 'table[style*="width:100%"] > tbody > tr > td[bgcolor="#1e3a5f"]'));
        });
    }

    /**
     * Names of the pictures of the product that show.
     *
     * @return list<string>
     */
    private function shown(Browser $browser): array
    {
        /** @var list<string> $names */
        $names = $browser->script(<<<'JS'
            const pictures = [...document.querySelectorAll('.mj-carousel-image img')];

            return pictures.filter((picture) => picture.offsetWidth > 0).map((picture) => picture.src.split('/').pop());
            JS)[0];

        return $names;
    }

    /**
     * Widths of the screen.
     *
     * @return array<string, array{int}>
     */
    public static function screens(): array
    {
        return [
            'as wide as the email' => [600],
            'phone' => [360],
        ];
    }

    /**
     * Screens, with the width of the product.
     *
     * @return array<string, array{int, int}>
     */
    public static function products(): array
    {
        return [
            'as wide as the email' => [600, 486],
            'phone' => [360, 296],
        ];
    }

    /**
     * Screens, with the width of the picture and the place of the text.
     *
     * @return array<string, array{int, int, int, bool}>
     */
    public static function events(): array
    {
        return [
            'as wide as the email' => [600, 300, 300, true],
            'phone' => [360, 360, 0, false],
        ];
    }

    /**
     * Screens, with the left edge and distance of each button.
     *
     * @return array<string, array{int, list<array{int, int}>}>
     */
    public static function buttons(): array
    {
        return [
            'as wide as the email' => [600, [[4, 0], [204, 0], [404, 0]]],
            'phone' => [360, [[4, 0], [4, 51], [4, 102]]],
        ];
    }
}
