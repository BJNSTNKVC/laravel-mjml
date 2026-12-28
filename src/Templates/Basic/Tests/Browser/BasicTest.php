<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\Basic\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class BasicTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'basic';
    }

    #[Test]
    public function it_shows_the_banner_behind_its_text_and_button(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $this->assertTrue($browser->script(<<<'JS'
                const banner = document.querySelector('td[background], table[background]').getBoundingClientRect();
                const button = document.querySelector('a').getBoundingClientRect();

                return banner.width === 600 && banner.top < button.top && banner.bottom > button.bottom;
                JS)[0]);
        });
    }

    /**
     * @param  array{int, int}  $photo
     * @param  array{int, int}  $text
     */
    #[Test]
    #[DataProvider('photos')]
    public function it_shows_the_photo_next_to_the_text_or_above_it(int $width, array $photo, array $text): void
    {
        $this->browse(function (Browser $browser) use ($width, $photo, $text): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([$photo, $text], $this->places($browser, 'img[alt="Mountains"], .mj-column-per-50:last-child'));
        });
    }

    /**
     * @param  list<array{int, int}>  $expected
     */
    #[Test]
    #[DataProvider('icons')]
    public function it_shows_the_icons_in_a_row_or_a_list(int $width, array $expected): void
    {
        $this->browse(function (Browser $browser) use ($width, $expected): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame($expected, $this->places($browser, '.mj-column-per-33-333333333333336 img'));
        });
    }

    /**
     * Screens, with the places of the photo and the text.
     *
     * @return array<string, array{int, array{int, int}, array{int, int}}>
     */
    public static function photos(): array
    {
        return [
            'as wide as the email' => [600, [50, 0], [300, -10]],
            'phone' => [360, [80, 0], [0, 210]],
        ];
    }

    /**
     * Screens, with the places of the icons.
     *
     * @return array<string, array{int, list<array{int, int}>}>
     */
    public static function icons(): array
    {
        return [
            'as wide as the email' => [600, [[50, 0], [250, 0], [450, 0]]],
            'phone' => [360, [[130, 0], [130, 120], [130, 240]]],
        ];
    }

    /**
     * Left edges of elements, and their distance below the first one.
     *
     * @return list<array{int, int}>
     */
    private function places(Browser $browser, string $selector): array
    {
        /** @var list<array{int, int}> $places */
        $places = $browser->script(<<<JS
            const boxes = [...document.querySelectorAll('{$selector}')].map((element) => element.getBoundingClientRect());

            return boxes.map((box) => [Math.round(box.left), Math.round(box.top - boxes[0].top)]);
            JS)[0];

        return $places;
    }
}
