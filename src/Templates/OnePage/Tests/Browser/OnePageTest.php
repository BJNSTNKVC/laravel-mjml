<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\OnePage\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class OnePageTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'one-page';
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_fills_the_width_of_the_screen_with_every_part(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            /** @var list<int> $widths */
            $widths = $browser->script(<<<'JS'
                const parts = [...document.querySelectorAll('body > div > table')];

                return parts.map((part) => Math.round(part.getBoundingClientRect().width));
                JS)[0];

            $this->assertSame([$width, $width, $width, $width, $width, $width, $width], $widths);
        });
    }

    /**
     * @param  array{int, int}  $logo
     * @param  array{int, int}  $links
     */
    #[Test]
    #[DataProvider('headers')]
    public function it_shows_the_logo_next_to_the_links_or_above_them(int $width, array $logo, array $links): void
    {
        $this->browse(function (Browser $browser) use ($width, $logo, $links): void {
            $this->viewport($browser, $width)->visit('/');

            $column = 'div:has(> table img[alt="Acme"])';

            $this->assertSame([$logo, $links], $this->places($browser, "img[alt=\"Acme\"], {$column} + div"));
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_keeps_the_links_in_a_row(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            [$about, $services, $projects] = $this->places($browser, '.mj-link');

            $this->assertSame([0, 0, 0], [$about[1], $services[1], $projects[1]]);
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_shows_the_banner_behind_its_text_and_button(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertTrue($browser->script(<<<'JS'
                const banner = document.querySelector('table[background]');
                const button = banner.querySelector('a').getBoundingClientRect();
                const title = banner.querySelector('td[align="center"] > div').getBoundingClientRect();
                const box = banner.getBoundingClientRect();

                return box.top < title.top && title.bottom < button.top && button.bottom < box.bottom;
                JS)[0]);
        });
    }

    /**
     * @param  list<int>  $expected
     */
    #[Test]
    #[DataProvider('features')]
    public function it_shows_the_features_in_a_row_or_a_list(int $width, array $expected, bool $isRow): void
    {
        $this->browse(function (Browser $browser) use ($width, $expected, $isRow): void {
            $this->viewport($browser, $width)->visit('/');

            [$first, $second, $third] = $this->places($browser, 'img[alt=""]');

            $this->assertSame($expected, [$first[0], $second[0], $third[0]]);
            $this->assertSame($isRow, $second[1] === 0);
            $this->assertSame($isRow, $third[1] === $second[1]);
        });
    }

    /**
     * @param  array{int, int}  $picture
     */
    #[Test]
    #[DataProvider('pictures')]
    public function it_shows_the_picture_next_to_its_text_or_above_it(int $width, array $picture, int $left, bool $isBelow): void
    {
        $this->browse(function (Browser $browser) use ($width, $picture, $left, $isBelow): void {
            $this->viewport($browser, $width)->visit('/');

            $column = 'div:has(> table img[alt="Shelf"])';

            [$image, $text] = $this->places($browser, "img[alt=\"Shelf\"], {$column} + div");

            $this->assertSame($picture, $image);
            $this->assertSame($left, $text[0]);
            $this->assertSame($isBelow, $text[1] >= 250);
        });
    }

    /**
     * Widths of screens.
     *
     * @return array<string, array{int}>
     */
    public static function screens(): array
    {
        return [
            'wider than the email' => [1000],
            'as wide as the email' => [600],
            'phone' => [360],
        ];
    }

    /**
     * Screens, with the places of the logo and the links.
     *
     * @return array<string, array{int, array{int, int}, array{int, int}}>
     */
    public static function headers(): array
    {
        return [
            'as wide as the email' => [600, [30, 0], [200, -6]],
            'phone' => [360, [110, 0], [0, 50]],
        ];
    }

    /**
     * Screens, with the left edges of the icons and whether they are in a row.
     *
     * @return array<string, array{int, list<int>, bool}>
     */
    public static function features(): array
    {
        return [
            'as wide as the email' => [600, [75, 275, 475], true],
            'phone' => [360, [155, 155, 155], false],
        ];
    }

    /**
     * Screens, with the place of the picture and that of its text.
     *
     * @return array<string, array{int, array{int, int}, int, bool}>
     */
    public static function pictures(): array
    {
        return [
            'as wide as the email' => [600, [25, 0], 300, false],
            'phone' => [360, [55, 0], 0, true],
        ];
    }
}
