<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\Card\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class CardTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'card';
    }

    /**
     * @param  array{int, int}  $name
     * @param  array{int, int}  $links
     */
    #[Test]
    #[DataProvider('headers')]
    public function it_shows_the_links_next_to_the_name_or_below_it(int $width, array $name, array $links): void
    {
        $this->browse(function (Browser $browser) use ($width, $name, $links): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([$name, $links], $this->places($browser, '.mj-column-per-35, .mj-column-per-65'));
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_shows_the_picture_behind_the_message(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            /** @var list<int> $space */
            $space = $browser->script(<<<'JS'
                const picture = document.querySelector('[background]').getBoundingClientRect();
                const button = document.querySelector('td[bgcolor="#c2410c"]').getBoundingClientRect();

                return [picture.width, picture.bottom - button.bottom].map(Math.round);
                JS)[0];

            $this->assertSame([$width, 130], $space);
        });
    }

    #[Test]
    #[DataProvider('edges')]
    public function it_fits_both_edges_to_the_card(int $width, int $point, int $stripes): void
    {
        $this->browse(function (Browser $browser) use ($width, $point, $stripes): void {
            $this->viewport($browser, $width)->visit('/');

            /** @var list<array{int, int}> $sizes */
            $sizes = $browser->script(<<<'JS'
                const boxes = [...document.images].map((image) => image.getBoundingClientRect());

                return boxes.map((box) => [Math.round(box.width), Math.round(box.height)]);
                JS)[0];

            $this->assertSame([[$width, $point], [$width, $stripes]], $sizes);
        });
    }

    /**
     * Screens, with the places of the name and the links.
     *
     * @return array<string, array{int, array{int, int}, array{int, int}}>
     */
    public static function headers(): array
    {
        return [
            'as wide as the email' => [600, [20, 0], [216, 0]],
            'phone' => [360, [20, 0], [20, 44]],
        ];
    }

    /**
     * Widths of the screens.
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
     * Screens, with the heights of the point and the stripes.
     *
     * @return array<string, array{int, int, int}>
     */
    public static function edges(): array
    {
        return [
            'as wide as the email' => [600, 40, 20],
            'phone' => [360, 24, 12],
        ];
    }
}
