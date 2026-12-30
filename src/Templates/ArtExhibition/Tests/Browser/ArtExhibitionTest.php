<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\ArtExhibition\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ArtExhibitionTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'art-exhibition';
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_starts_everything_at_the_same_edge(int $screen, int $left): void
    {
        $this->browse(function (Browser $browser) use ($screen, $left): void {
            $this->viewport($browser, $screen)->visit('/');

            $this->assertSame([$left, $left, $left, $left, $left], $browser->script(<<<'JS'
                const images = ['logo', 'tiles', 'arches'].map((name) => document.querySelector(`img[src*="${name}"]`));
                const title = [...document.querySelectorAll('td > div')].findLast((text) => text.textContent.trim() === 'Where and when');
                const button = document.querySelector('td[bgcolor] > a').closest('td');

                return [...images, title, button].map((element) => Math.round(element.getBoundingClientRect().left));
                JS)[0]);
        });
    }

    #[Test]
    #[DataProvider('patterns')]
    public function it_hangs_the_patterns_from_the_top_of_their_section(string $name, string $color, int $width): void
    {
        $this->browse(function (Browser $browser) use ($name, $color, $width): void {
            $this->viewport($browser, 360, 3000)->visit('/');

            $this->assertSame([0, $color, $width], $browser->script(<<<JS
                const pattern = document.querySelector('img[src*="{$name}"]');
                const elements = document.elementsFromPoint(10, pattern.getBoundingClientRect().top + 10);
                const section = elements.find((element) => getComputedStyle(element).backgroundColor !== 'rgba(0, 0, 0, 0)');

                return [
                    Math.round(pattern.getBoundingClientRect().top - section.getBoundingClientRect().top),
                    getComputedStyle(section).backgroundColor,
                    Math.round(pattern.getBoundingClientRect().width),
                ];
                JS)[0]);
        });
    }

    #[Test]
    #[DataProvider('pictures')]
    public function it_fills_the_email_with_the_picture(int $screen, int $left, int $width): void
    {
        $this->browse(function (Browser $browser) use ($screen, $left, $width): void {
            $this->viewport($browser, $screen)->visit('/');

            $this->assertSame([$left, $width], $browser->script(<<<'JS'
                const picture = document.querySelector('img[src*="gallery"]').getBoundingClientRect();

                return [Math.round(picture.left), Math.round(picture.width)];
                JS)[0]);
        });
    }

    #[Test]
    public function it_keeps_the_social_networks_in_a_row_on_phones(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 360)->visit('/');

            $this->assertSame([[30, 0], [66, 0], [102, 0]], $this->places($browser, 'img[src*="social"]'));
        });
    }

    /**
     * Screens, with the left edge of the contents.
     *
     * @return array<string, array{int, int}>
     */
    public static function screens(): array
    {
        return [
            'wider than the email' => [800, 130],
            'as wide as the email' => [600, 30],
            'phone' => [360, 30],
        ];
    }

    /**
     * Patterns, with the color behind them and their width.
     *
     * @return array<string, array{string, string, int}>
     */
    public static function patterns(): array
    {
        return [
            'above the quote' => ['tiles', 'rgb(194, 65, 12)', 240],
            'above the tickets' => ['arches', 'rgb(251, 211, 141)', 300],
        ];
    }

    /**
     * Screens, with the left edge and width of the picture.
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
}
