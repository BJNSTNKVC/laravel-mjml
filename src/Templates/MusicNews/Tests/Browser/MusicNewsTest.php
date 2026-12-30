<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\MusicNews\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class MusicNewsTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'music-news';
    }

    #[Test]
    #[DataProvider('headers')]
    public function it_keeps_the_date_next_to_the_logo(int $width, int $left, int $right): void
    {
        $this->browse(function (Browser $browser) use ($width, $left, $right): void {
            $this->viewport($browser, $width)->visit('/');

            /** @var array{int, int, bool} $header */
            $header = $browser->script(<<<'JS'
                const logo = document.querySelector('img[alt="Acme"]').getBoundingClientRect();
                const date = document.querySelector('td[align="right"] > div').getBoundingClientRect();
                const isBeside = logo.right < date.left && logo.top < date.top && date.bottom < logo.bottom;

                return [Math.round(logo.left), Math.round(date.right), isBeside];
                JS)[0];

            $this->assertSame([$left, $right, true], $header);
        });
    }

    #[Test]
    #[DataProvider('pictures')]
    public function it_fills_the_width_of_the_email_with_each_picture(int $screen, int $width, int $height): void
    {
        $this->browse(function (Browser $browser) use ($screen, $width, $height): void {
            $this->viewport($browser, $screen)->visit('/');

            /** @var list<array{int, int}> $sizes */
            $sizes = $browser->script(<<<'JS'
                const pictures = [...document.querySelectorAll('a > img[src*="music-news"]')];
                const boxes = pictures.map((picture) => picture.getBoundingClientRect());

                return boxes.map((box) => [Math.round(box.width), Math.round(box.height)]);
                JS)[0];

            $this->assertSame([[$width, $height], [$width, $height], [$width, $height], [$width, $height]], $sizes);
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_shows_each_text_below_its_picture(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            /** @var list<bool> $parts */
            $parts = $browser->script(<<<'JS'
                const pictures = [...document.querySelectorAll('a > img[src*="music-news"]')];

                return pictures.map((picture) => {
                    const row = picture.closest('table').closest('tr');
                    const heading = row.nextElementSibling;
                    const text = heading.nextElementSibling;
                    const [first, second, third] = [row, heading, text].map((part) => part.getBoundingClientRect());

                    return first.bottom <= second.top && second.bottom <= third.top;
                });
                JS)[0];

            $this->assertSame([true, true, true, true], $parts);
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_leaves_the_same_space_between_the_parts(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            /** @var list<int> $spaces */
            $spaces = $browser->script(<<<'JS'
                const pictures = [...document.querySelectorAll('a > img[src*="music-news"]')];
                const parts = pictures.map((picture) => picture.closest('.mj-outlook-group-fix').getBoundingClientRect());

                return parts.slice(1).map((part, index) => Math.round(part.top - parts[index].bottom));
                JS)[0];

            $this->assertSame([20, 20, 20], $spaces);
        });
    }

    #[Test]
    #[DataProvider('networks')]
    public function it_shows_the_networks_in_a_row(int $width, int $left): void
    {
        $this->browse(function (Browser $browser) use ($width, $left): void {
            $this->viewport($browser, $width)->visit('/');

            $icons = $this->places($browser, 'a > img[width="28"]');

            $this->assertSame([[$left, 0], [$left + 52, 0], [$left + 104, 0], [$left + 156, 0]], $icons);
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
            'as wide as the email' => [600],
            'phone' => [360],
        ];
    }

    /**
     * Screens, with the left edge of the logo and the right edge of the date.
     *
     * @return array<string, array{int, int, int}>
     */
    public static function headers(): array
    {
        return [
            'as wide as the email' => [600, 25, 575],
            'phone' => [360, 25, 335],
        ];
    }

    /**
     * Screens, with the width and height of each picture.
     *
     * @return array<string, array{int, int, int}>
     */
    public static function pictures(): array
    {
        return [
            'as wide as the email' => [600, 600, 300],
            'phone' => [360, 360, 180],
        ];
    }

    /**
     * Screens, with the left edge of the first icon.
     *
     * @return array<string, array{int, int}>
     */
    public static function networks(): array
    {
        return [
            'as wide as the email' => [600, 208],
            'phone' => [360, 88],
        ];
    }
}
