<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\TravelDeals\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Illuminate\Support\Collection;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class TravelDealsTest extends TemplateTestCase
{
    protected function template(): string
    {
        return 'travel-deals';
    }

    #[Test]
    public function it_shows_the_menu_in_one_row(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $links = Collection::make($this->places($browser, '.mj-link'));

            $this->assertSame(['North', 'South', 'By train', 'Gift cards'], $this->links($browser));
            $this->assertSame([0], $links->pluck(1)->unique()->all());
        });
    }

    #[Test]
    public function it_folds_the_menu_behind_an_icon_on_phones(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 360)->visit('/');

            $this->assertSame([], $this->links($browser));

            $browser->click('.mj-menu-label');

            $this->assertSame(['North', 'South', 'By train', 'Gift cards'], $this->links($browser));
        });
    }

    /**
     * @param  array{int, int}  $sides
     */
    #[Test]
    #[DataProvider('banners')]
    public function it_keeps_both_titles_on_the_banner(int $width, array $sides, bool $isRow): void
    {
        $this->browse(function (Browser $browser) use ($width, $sides, $isRow): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([...$sides, $isRow, true], $browser->script(<<<'JS'
                const banner = document.querySelector('[background*="hero"]').getBoundingClientRect();
                const [north, south] = ['Cool air', 'Warm sand'].map((title) => {
                    const text = [...document.querySelectorAll('td > div')].findLast((element) => element.textContent.includes(title));

                    return text.getBoundingClientRect();
                });

                const inside = north.top > banner.top && south.bottom < banner.bottom && north.bottom < south.bottom;

                return [Math.round(north.left), Math.round(south.right), north.right < south.left, inside];
                JS)[0]);
        });
    }

    /**
     * @param  list<int>  $lefts
     */
    #[Test]
    #[DataProvider('trips')]
    public function it_shows_each_kind_of_trip_in_a_column_or_below_the_other(int $width, array $lefts, int $rows, int $size): void
    {
        $this->browse(function (Browser $browser) use ($width, $lefts, $rows, $size): void {
            $this->viewport($browser, $width)->visit('/');

            $names = ['cabins', 'fjord', 'safari', 'canyon'];
            $pictures = Collection::make($names)->map(fn (string $name): string => "img[src*=\"/{$name}\"]")->implode(', ');
            $places = Collection::make($this->places($browser, $pictures));

            $this->assertSame($lefts, $places->pluck(0)->all());
            $this->assertCount($rows, $places->pluck(1)->unique());
            $this->assertSame($size, $browser->script("return document.querySelector('img[src*=\"/cabins\"]').width;")[0]);
        });
    }

    #[Test]
    public function it_shows_old_prices_in_the_color_of_the_current_ones(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            /** @var list<bool> $matches */
            $matches = $browser->script(<<<'JS'
                const color = (element) => getComputedStyle(element).color;

                return [...document.querySelectorAll('s')].map((price) => color(price) === color(price.parentElement));
                JS)[0];

            $this->assertSame([true, true, true, true], $matches);
        });
    }

    #[Test]
    public function it_lines_up_the_buttons_of_trips_in_a_row(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            /** @var list<int> $tops */
            $tops = $browser->script(<<<'JS'
                const names = ['Pick a cabin', 'Meet the herd', 'See the route', 'Plan the hike'];
                const links = [...document.querySelectorAll('a')];
                const buttons = names.map((name) => links.find((link) => link.textContent.trim() === name));

                return buttons.map((button) => Math.round(button.getBoundingClientRect().top));
                JS)[0];

            $this->assertSame([2, 2], Collection::make($tops)->countBy()->values()->all());
        });
    }

    #[Test]
    #[DataProvider('services')]
    public function it_shows_the_services_in_a_row_or_below_each_other(int $width, int $rows): void
    {
        $this->browse(function (Browser $browser) use ($width, $rows): void {
            $this->viewport($browser, $width)->visit('/');

            $icons = 'img[src*="night-train"], img[src*="free-changes"], img[src*="local-guide"]';
            $places = Collection::make($this->places($browser, $icons));

            $this->assertCount(3, $places);
            $this->assertCount($rows, $places->pluck(1)->unique());
        });
    }

    /**
     * Names of the links in the menu that show.
     *
     * @return list<string>
     */
    private function links(Browser $browser): array
    {
        /** @var list<string> $names */
        $names = $browser->script(<<<'JS'
            const links = [...document.querySelectorAll('.mj-link')];

            return links.filter((link) => link.offsetWidth > 0).map((link) => link.textContent.trim());
            JS)[0];

        return $names;
    }

    /**
     * Screens, with the outer edges of the titles.
     *
     * @return array<string, array{int, array{int, int}, bool}>
     */
    public static function banners(): array
    {
        return [
            'as wide as the email' => [600, [25, 575], true],
            'phone' => [360, [25, 335], false],
        ];
    }

    /**
     * Screens, with the places and the width of the pictures.
     *
     * @return array<string, array{int, list<int>, int, int}>
     */
    public static function trips(): array
    {
        return [
            'as wide as the email' => [600, [25, 25, 325, 325], 2, 250],
            'phone' => [360, [25, 25, 25, 25], 4, 310],
        ];
    }

    /**
     * Screens, with the number of rows.
     *
     * @return array<string, array{int, int}>
     */
    public static function services(): array
    {
        return [
            'as wide as the email' => [600, 1],
            'phone' => [360, 3],
        ];
    }
}
