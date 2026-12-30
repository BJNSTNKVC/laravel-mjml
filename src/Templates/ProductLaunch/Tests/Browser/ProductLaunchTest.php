<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\ProductLaunch\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ProductLaunchTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'product-launch';
    }

    #[Test]
    #[DataProvider('pictures')]
    public function it_fills_the_email_with_the_large_pictures(int $screen, int $left, int $width): void
    {
        $this->browse(function (Browser $browser) use ($screen, $left, $width): void {
            $this->viewport($browser, $screen)->visit('/');

            $this->assertSame([[$left, $width], [$left, $width]], $browser->script(<<<'JS'
                const pictures = ['colors', 'walk'].map((name) => document.querySelector(`img[src*="${name}"]`));
                const boxes = pictures.map((picture) => picture.getBoundingClientRect());

                return boxes.map((box) => [Math.round(box.left), Math.round(box.width)]);
                JS)[0]);
        });
    }

    #[Test]
    #[DataProvider('rows')]
    public function it_changes_the_side_of_the_pictures(string $name, int $picture, int $button): void
    {
        $this->browse(function (Browser $browser) use ($name, $picture, $button): void {
            $this->viewport($browser, 600)->visit('/');

            $this->assertSame([$picture, $button, true], $this->sides($browser, $name));
        });
    }

    #[Test]
    #[DataProvider('names')]
    public function it_shows_the_pictures_above_the_buttons_on_phones(string $name): void
    {
        $this->browse(function (Browser $browser) use ($name): void {
            $this->viewport($browser, 360)->visit('/');

            $this->assertSame([30, 0, false], $this->sides($browser, $name));
        });
    }

    #[Test]
    #[DataProvider('colors')]
    public function it_writes_the_buttons_in_the_color_of_their_section(string $name, string $color): void
    {
        $this->browse(function (Browser $browser) use ($name, $color): void {
            $this->viewport($browser, 600)->visit('/');

            $this->assertSame([$color, $color], $browser->script(<<<JS
                const picture = document.querySelector('img[src*="{$name}"]');
                const parents = [];

                for (let element = picture; element; element = element.parentElement) {
                    parents.push(element);
                }

                const section = parents.find((element) => getComputedStyle(element).backgroundColor !== 'rgba(0, 0, 0, 0)');
                const button = section.querySelector('td[bgcolor] > a');

                return [getComputedStyle(section).backgroundColor, getComputedStyle(button).color];
                JS)[0]);
        });
    }

    /**
     * Left edges of a picture and the column of its button, and whether they share a row.
     *
     * @return array{int, int, bool}
     */
    private function sides(Browser $browser, string $name): array
    {
        /** @var array{int, int, bool} $sides */
        $sides = $browser->script(<<<JS
            const image = document.querySelector('img[src*="{$name}"]');
            const column = image.closest('.mj-outlook-group-fix');
            const other = [...column.parentElement.children].find((element) => element !== column);
            const picture = image.getBoundingClientRect();
            const button = other.querySelector('td[bgcolor] > a').getBoundingClientRect();

            return [
                Math.round(picture.left),
                Math.round(other.getBoundingClientRect().left),
                button.top < picture.bottom,
            ];
            JS)[0];

        return $sides;
    }

    /**
     * Screens, with the left edge and width of the large pictures.
     *
     * @return array<string, array{int, int, int}>
     */
    public static function pictures(): array
    {
        return [
            'wider than the email' => [800, 100, 600],
            'as wide as the email' => [600, 0, 600],
            'phone' => [360, 0, 360],
        ];
    }

    /**
     * Pictures, with their left edge and that of the column next to them.
     *
     * @return array<string, array{string, int, int}>
     */
    public static function rows(): array
    {
        return [
            'what makes it special' => ['bag', 300, 0],
            'order' => ['wind', 0, 300],
            'designs' => ['designs', 300, 0],
        ];
    }

    /**
     * Pictures that come before their button.
     *
     * @return array<string, array{string}>
     */
    public static function names(): array
    {
        return [
            'order' => ['wind'],
            'designs' => ['designs'],
        ];
    }

    /**
     * Pictures in a section with a color, with that color.
     *
     * @return array<string, array{string, string}>
     */
    public static function colors(): array
    {
        return [
            'order' => ['wind', 'rgb(15, 118, 110)'],
            'designs' => ['designs', 'rgb(157, 23, 77)'],
        ];
    }
}
