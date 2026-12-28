<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\CompanyDigest\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Illuminate\Support\Arr;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class CompanyDigestTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'company-digest';
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_keeps_the_portrait_next_to_the_name_of_the_editor(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            /** @var array{int, int, bool} $editor */
            $editor = $browser->script(<<<'JS'
                const portrait = document.querySelector('img[src*="portrait"]').getBoundingClientRect();
                const name = document.querySelector('strong').getBoundingClientRect();
                const isBeside = portrait.top < name.top && name.bottom < portrait.bottom;

                return [Math.round(portrait.left), Math.round(name.left), isBeside];
                JS)[0];

            $this->assertSame([25, 100, true], $editor);
        });
    }

    #[Test]
    public function it_shows_the_small_pictures_on_the_right_of_their_articles(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $pictures = $this->places($browser, 'img[width="100"]');
            $titles = $this->places($browser, '.title > div');

            $this->assertSame([[475, 0], [475, 120], [475, 240], [475, 360]], $pictures);
            $this->assertSame([[25, 0], [25, 120], [25, 240], [25, 360]], Arr::take($titles, 4));
        });
    }

    #[Test]
    public function it_shows_the_small_pictures_above_their_articles_on_phones(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 360)->visit('/');

            /** @var list<array{int, int, bool}> $articles */
            $articles = $browser->script(<<<'JS'
                const pictures = [...document.querySelectorAll('img[width="100"]')];
                const titles = [...document.querySelectorAll('.title > div')];

                return pictures.map((picture, index) => {
                    const [first, second] = [picture, titles[index]].map((part) => part.getBoundingClientRect());

                    return [Math.round(first.left), Math.round(second.left), first.bottom < second.top];
                });
                JS)[0];

            $this->assertSame([[25, 25, true], [25, 25, true], [25, 25, true], [25, 25, true]], $articles);
        });
    }

    #[Test]
    #[DataProvider('pictures')]
    public function it_fits_the_large_pictures_between_their_title_and_text(int $screen, int $width, int $height): void
    {
        $this->browse(function (Browser $browser) use ($screen, $width, $height): void {
            $this->viewport($browser, $screen)->visit('/');

            /** @var list<array{int, int, bool}> $articles */
            $articles = $browser->script(<<<'JS'
                const pictures = [...document.querySelectorAll('img[width="550"]')];

                return pictures.map((picture) => {
                    const row = picture.closest('table').closest('tr');
                    const title = row.previousElementSibling.getBoundingClientRect();
                    const text = row.nextElementSibling.getBoundingClientRect();
                    const box = picture.getBoundingClientRect();

                    return [Math.round(box.width), Math.round(box.height), title.bottom <= box.top && box.bottom <= text.top];
                });
                JS)[0];

            $this->assertSame([[$width, $height, true], [$width, $height, true], [$width, $height, true]], $articles);
        });
    }

    #[Test]
    #[DataProvider('networks')]
    public function it_keeps_the_networks_in_a_row_next_to_the_logo(int $width, int $left): void
    {
        $this->browse(function (Browser $browser) use ($width, $left): void {
            $this->viewport($browser, $width)->visit('/');

            /** @var bool $isBeside */
            $isBeside = $browser->script(<<<'JS'
                const logo = document.querySelector('img[alt="Acme"]').getBoundingClientRect();
                const icon = document.querySelector('img[alt="LinkedIn"]').getBoundingClientRect();

                return logo.right < icon.left && logo.top < icon.top && icon.bottom < logo.bottom;
                JS)[0];

            $icons = $this->places($browser, 'a > img[width="24"]');

            $this->assertTrue($isBeside);
            $this->assertSame([[$left, 0], [$left + 32, 0], [$left + 64, 0], [$left + 96, 0]], $icons);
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
     * Screens, with the width and height of each large picture.
     *
     * @return array<string, array{int, int, int}>
     */
    public static function pictures(): array
    {
        return [
            'as wide as the email' => [600, 550, 170],
            'phone' => [360, 310, 96],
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
            'as wide as the email' => [600, 455],
            'phone' => [360, 215],
        ];
    }
}
