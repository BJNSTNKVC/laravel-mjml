<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\BlackFriday\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class BlackFridayTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'black-friday';
    }

    /**
     * @param  list<array{int, int}>  $expected
     */
    #[Test]
    #[DataProvider('menus')]
    public function it_shows_the_menu_in_a_row(int $width, array $expected): void
    {
        $this->browse(function (Browser $browser) use ($width, $expected): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame($expected, $this->places($browser, '.mj-link'));
        });
    }

    #[Test]
    #[DataProvider('images')]
    public function it_shows_the_large_image_from_edge_to_edge(int $screen, int $height): void
    {
        $this->browse(function (Browser $browser) use ($screen, $height): void {
            $this->viewport($browser, $screen)->visit('/');

            /** @var list<int> $box */
            $box = $browser->script(<<<'JS'
                const box = document.querySelector('img[alt="Gifts"]').getBoundingClientRect();

                return [box.left, box.width, box.height].map(Math.round);
                JS)[0];

            $this->assertSame([0, $screen, $height], $box);
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_keeps_the_title_on_two_lines(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            $height = $browser->script(<<<'JS'
                const texts = [...document.querySelectorAll('td > div')];
                const title = texts.findLast((element) => element.textContent.trim() === 'Black Fridaystarts today');

                return Math.round(title.getBoundingClientRect().height);
                JS)[0];

            $this->assertSame(106, $height);
        });
    }

    /**
     * Screens, with the places of the links.
     *
     * @return array<string, array{int, list<array{int, int}>}>
     */
    public static function menus(): array
    {
        return [
            'as wide as the email' => [600, [[168, 0], [258, 0], [342, 0]]],
            'phone' => [360, [[48, 0], [138, 0], [222, 0]]],
        ];
    }

    /**
     * Screens, with the height of the large image.
     *
     * @return array<string, array{int, int}>
     */
    public static function images(): array
    {
        return [
            'as wide as the email' => [600, 350],
            'phone' => [360, 210],
        ];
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
}
