<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\LocationOpening\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class LocationOpeningTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'location-opening';
    }

    #[Test]
    #[DataProvider('halves')]
    public function it_joins_both_halves_of_the_picture(int $screen, int $left, int $width): void
    {
        $this->browse(function (Browser $browser) use ($screen, $left, $width): void {
            $this->viewport($browser, $screen)->visit('/');

            $this->assertSame([[$left, $width], [$left, $width], 0], $browser->script(<<<'JS'
                const halves = [...document.querySelectorAll('img[src*="ribbon"]')];
                const [top, bottom] = halves.map((half) => half.getBoundingClientRect());

                return [
                    [Math.round(top.left), Math.round(top.width)],
                    [Math.round(bottom.left), Math.round(bottom.width)],
                    Math.round(bottom.top - top.bottom),
                ];
                JS)[0]);
        });
    }

    #[Test]
    public function it_fills_the_screen_behind_the_upper_half_only(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 800)->visit('/');

            $this->assertSame(['rgb(30, 58, 95)', 'rgb(219, 227, 238)'], $browser->script(<<<'JS'
                const seam = document.querySelector('img[src*="ribbon-bottom"]').getBoundingClientRect().top;

                const color = (top) => {
                    const elements = document.elementsFromPoint(20, top);
                    const colors = elements.map((element) => getComputedStyle(element).backgroundColor);

                    return colors.find((name) => name !== 'rgba(0, 0, 0, 0)');
                };

                return [color(seam - 10), color(seam + 10)];
                JS)[0]);
        });
    }

    #[Test]
    #[DataProvider('buttons')]
    public function it_shows_both_buttons_in_the_same_width(int $screen, int $left): void
    {
        $this->browse(function (Browser $browser) use ($screen, $left): void {
            $this->viewport($browser, $screen)->visit('/');

            $this->assertSame([[$left, 280], [$left, 280]], $browser->script(<<<'JS'
                const buttons = [...document.querySelectorAll('td[bgcolor] > a')].map((link) => link.closest('td'));
                const boxes = buttons.map((button) => button.getBoundingClientRect());

                return boxes.map((box) => [Math.round(box.left), Math.round(box.width)]);
                JS)[0]);
        });
    }

    /**
     * @param  list<array{int, int}>  $places
     */
    #[Test]
    #[DataProvider('pictures')]
    public function it_stacks_the_pictures_on_phones(int $screen, array $places): void
    {
        $this->browse(function (Browser $browser) use ($screen, $places): void {
            $this->viewport($browser, $screen)->visit('/');

            $this->assertSame($places, $this->places($browser, 'img[src*="bread"], img[src*="cake"]'));
        });
    }

    #[Test]
    public function it_shows_the_hours_next_to_the_address(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $this->assertSame([['Where', 40, 0], ['When', 325, 0]], $this->labels($browser));
        });
    }

    #[Test]
    public function it_shows_the_hours_below_the_address_on_phones(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 360)->visit('/');

            [$where, $when] = $this->labels($browser);

            $this->assertSame(['Where', 40, 0], $where);
            $this->assertSame(['When', 40], [$when[0], $when[1]]);
            $this->assertGreaterThan(0, $when[2]);
        });
    }

    /**
     * Text, left edge and distance below the first one of each label.
     *
     * @return array{array{string, int, int}, array{string, int, int}}
     */
    private function labels(Browser $browser): array
    {
        /** @var array{array{string, int, int}, array{string, int, int}} $labels */
        $labels = $browser->script(<<<'JS'
            const texts = [...document.querySelectorAll('td > div')];
            const labels = ['Where', 'When'].map((name) => texts.findLast((text) => text.textContent.trim() === name));
            const boxes = labels.map((label) => label.getBoundingClientRect());

            return labels.map((label, index) => {
                return [label.textContent.trim(), Math.round(boxes[index].left), Math.round(boxes[index].top - boxes[0].top)];
            });
            JS)[0];

        return $labels;
    }

    /**
     * Screens, with the left edge and width of the picture.
     *
     * @return array<string, array{int, int, int}>
     */
    public static function halves(): array
    {
        return [
            'wider than the email' => [800, 100, 600],
            'as wide as the email' => [600, 0, 600],
            'phone' => [360, 0, 360],
        ];
    }

    /**
     * Screens, with the left edge of the buttons.
     *
     * @return array<string, array{int, int}>
     */
    public static function buttons(): array
    {
        return [
            'as wide as the email' => [600, 160],
            'phone' => [360, 40],
        ];
    }

    /**
     * Screens, with the place of each picture.
     *
     * @return array<string, array{int, list<array{int, int}>}>
     */
    public static function pictures(): array
    {
        return [
            'as wide as the email' => [600, [[40, 0], [325, 0]]],
            'phone' => [360, [[40, 0], [40, 230]]],
        ];
    }
}
