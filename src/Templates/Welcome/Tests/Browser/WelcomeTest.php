<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\Welcome\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class WelcomeTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'welcome';
    }

    #[Test]
    #[DataProvider('images')]
    public function it_shows_the_image_from_edge_to_edge(int $screen, int $height): void
    {
        $this->browse(function (Browser $browser) use ($screen, $height): void {
            $this->viewport($browser, $screen)->visit('/');

            /** @var list<int> $box */
            $box = $browser->script(<<<'JS'
                const box = document.querySelector('img[alt="Acme"]').getBoundingClientRect();

                return [box.left, box.top, box.width, box.height].map(Math.round);
                JS)[0];

            $this->assertSame([0, 0, $screen, $height], $box);
        });
    }

    #[Test]
    #[DataProvider('images')]
    public function it_shows_the_title_right_below_the_image(int $screen, int $height): void
    {
        $this->browse(function (Browser $browser) use ($screen, $height): void {
            $this->viewport($browser, $screen)->visit('/');

            $title = 'body > div > div:nth-of-type(2)';

            $this->assertSame([[0, 0], [0, $height]], $this->places($browser, "img[alt=\"Acme\"], {$title}"));
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_lines_up_the_button_with_the_text(int $screen): void
    {
        $this->browse(function (Browser $browser) use ($screen): void {
            $this->viewport($browser, $screen)->visit('/');

            /** @var list<int> $edges */
            $edges = $browser->script(<<<'JS'
                const cells = [...document.querySelectorAll('td[align="left"] > div, td[align="left"] > table')];

                return cells.map((cell) => Math.round(cell.getBoundingClientRect().left));
                JS)[0];

            $this->assertSame([25, 25, 25, 25, 25, 25], $edges);
        });
    }

    /**
     * Screens, with the height of the image.
     *
     * @return array<string, array{int, int}>
     */
    public static function images(): array
    {
        return [
            'as wide as the email' => [600, 200],
            'phone' => [360, 120],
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
