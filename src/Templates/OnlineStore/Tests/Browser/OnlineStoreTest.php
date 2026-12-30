<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\OnlineStore\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Illuminate\Support\Collection;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class OnlineStoreTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'online-store';
    }

    #[Test]
    public function it_shows_the_menu_next_to_the_logo(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $links = Collection::make($this->places($browser, '.mj-link'));

            $this->assertSame(['Plants', 'Pots', 'Plant care'], $this->links($browser));
            $this->assertSame([0], $links->pluck(1)->unique()->all());
            $this->assertGreaterThanOrEqual(300, $links->pluck(0)->min());
        });
    }

    #[Test]
    public function it_folds_the_menu_behind_an_icon_on_phones(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 360)->visit('/');

            $this->assertSame([], $this->links($browser));

            $browser->click('.mj-menu-label');

            $this->assertSame(['Plants', 'Pots', 'Plant care'], $this->links($browser));
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_keeps_the_promise_next_to_its_icon(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertTrue($browser->script(<<<'JS'
                const icon = document.querySelector('img[src*="heart"]').getBoundingClientRect();
                const promise = document.querySelector('span[style*="bold"]').parentElement.getBoundingClientRect();

                return icon.right < promise.left && promise.top < icon.bottom && icon.top < promise.bottom;
                JS)[0]);
        });
    }

    /**
     * @param  list<int>  $lefts
     */
    #[Test]
    #[DataProvider('products')]
    public function it_shows_three_products_in_a_row_or_one(int $width, array $lefts, int $rows): void
    {
        $this->browse(function (Browser $browser) use ($width, $lefts, $rows): void {
            $this->viewport($browser, $width)->visit('/');

            $names = ['cactus', 'monstera', 'snake-plant', 'coin-plant', 'string-of-pearls', 'watering-can'];
            $pictures = Collection::make($names)->map(fn (string $name): string => "img[src*=\"/{$name}\"]")->implode(', ');
            $places = Collection::make($this->places($browser, $pictures));

            $this->assertSame($lefts, $places->pluck(0)->all());
            $this->assertCount($rows, $places->pluck(1)->unique());
        });
    }

    #[Test]
    public function it_lines_up_the_buttons_of_products_in_a_row(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            /** @var list<int> $tops */
            $tops = $browser->script(<<<'JS'
                const buttons = [...document.querySelectorAll('a')].filter((link) => link.textContent.trim() === 'Add to basket');

                return buttons.map((button) => Math.round(button.getBoundingClientRect().top));
                JS)[0];

            $this->assertSame([3, 3, 2], Collection::make($tops)->countBy()->values()->all());
        });
    }

    /**
     * @param  array{int, int}  $jar
     * @param  array{int, int}  $orchid
     */
    #[Test]
    #[DataProvider('features')]
    public function it_shows_featured_products_on_either_side_or_above_their_text(int $width, array $jar, array $orchid, bool $isRow): void
    {
        $this->browse(function (Browser $browser) use ($width, $jar, $orchid, $isRow): void {
            $this->viewport($browser, $width)->visit('/');

            foreach (['terrarium' => $jar, 'orchid' => $orchid] as $name => $expected) {
                $this->assertSame([...$expected, $isRow], $browser->script(<<<JS
                    const image = document.querySelector('img[src*="{$name}"]');
                    const column = image.closest('.mj-outlook-group-fix');
                    const picture = image.getBoundingClientRect();
                    const text = column.nextElementSibling.getBoundingClientRect();

                    return [Math.round(picture.left), Math.round(picture.width), text.top < picture.bottom];
                    JS)[0]);
            }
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
     * Screens, with the left edge of each product and the number of rows.
     *
     * @return array<string, array{int, list<int>, int}>
     */
    public static function products(): array
    {
        return [
            'as wide as the email' => [600, [25, 225, 425, 25, 225, 425], 2],
            'phone' => [360, [105, 105, 105, 105, 105, 105], 6],
        ];
    }

    /**
     * Screens, with the left edge and width of each picture.
     *
     * @return array<string, array{int, array{int, int}, array{int, int}, bool}>
     */
    public static function features(): array
    {
        return [
            'as wide as the email' => [600, [0, 300], [300, 300], true],
            'phone' => [360, [0, 360], [0, 360], false],
        ];
    }
}
