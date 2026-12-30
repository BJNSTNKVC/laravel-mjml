<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\RealEstate\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class RealEstateTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'real-estate';
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_keeps_the_size_of_the_picture_behind_each_home(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([['600px 400px', '0% 0%'], ['600px 400px', '100% 0%']], $browser->script(<<<'JS'
                const styles = [...document.querySelectorAll('[background]')].map((home) => getComputedStyle(home));

                return styles.map((style) => [style.backgroundSize, style.backgroundPosition]);
                JS)[0]);
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_shows_the_name_of_each_home_below_its_house(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            /** @var list<int> $spaces */
            $spaces = $browser->script(<<<'JS'
                const homes = [...document.querySelectorAll('[background]')];

                return homes.map((home) => {
                    const name = [...home.querySelectorAll('div')].findLast((text) => getComputedStyle(text).fontSize === '36px');

                    return Math.round(name.getBoundingClientRect().top - home.getBoundingClientRect().top);
                });
                JS)[0];

            $this->assertSame([286, 286], $spaces);
        });
    }

    #[Test]
    public function it_shows_each_card_next_to_the_name(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $this->assertSame([[354, 30, 216], [30, 30, 216]], $this->cards($browser));
        });
    }

    #[Test]
    public function it_shows_each_card_below_the_name_on_phones(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 360)->visit('/');

            $this->assertSame([[30, 365, 300], [30, 365, 300]], $this->cards($browser));
        });
    }

    /**
     * @param  list<array{int, int}>  $sizes
     */
    #[Test]
    #[DataProvider('pictures')]
    public function it_fits_each_picture_in_its_column(int $screen, array $sizes): void
    {
        $this->browse(function (Browser $browser) use ($screen, $sizes): void {
            $this->viewport($browser, $screen)->visit('/');

            $this->assertSame($sizes, $browser->script(<<<'JS'
                const pictures = [...document.querySelectorAll('img[src*="living-room"], img[src*="front-door"]')];
                const boxes = pictures.map((picture) => picture.getBoundingClientRect());

                return boxes.map((box) => [Math.round(box.width), Math.round(box.height)]);
                JS)[0]);
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_starts_each_path_at_an_edge_of_the_email(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            /** @var array{int, int} $edges */
            $edges = $browser->script(<<<'JS'
                const [route, lane] = ['route', 'lane'].map((name) => {
                    return document.querySelector(`img[src*="${name}"]`).getBoundingClientRect();
                });

                return [Math.round(route.left), Math.round(lane.right)];
                JS)[0];

            $this->assertSame([0, $width], $edges);
        });
    }

    #[Test]
    public function it_shows_the_tips_side_by_side(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $this->assertSame([[30, 0], [218, 0], [406, 0]], $this->places($browser, '[class*="mj-column-per-33"] strong'));
        });
    }

    /**
     * Left edge, distance from the top of the picture and width of each card.
     *
     * @return list<array{int, int, int}>
     */
    private function cards(Browser $browser): array
    {
        /** @var list<array{int, int, int}> $cards */
        $cards = $browser->script(<<<'JS'
            const homes = [...document.querySelectorAll('[background]')];

            return homes.map((home) => {
                const card = home.querySelector('img[src*="eaves"]').getBoundingClientRect();
                const top = home.getBoundingClientRect().top;

                return [Math.round(card.left), Math.round(card.top - top), Math.round(card.width)];
            });
            JS)[0];

        return $cards;
    }

    /**
     * Widths of screens.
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
     * Screens, with the width and height of each picture.
     *
     * @return array<string, array{int, list<array{int, int}>}>
     */
    public static function pictures(): array
    {
        return [
            'as wide as the email' => [600, [[216, 216], [280, 200]]],
            'phone' => [360, [[300, 300], [300, 214]]],
        ];
    }
}
