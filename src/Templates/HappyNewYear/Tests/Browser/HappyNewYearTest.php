<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\HappyNewYear\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class HappyNewYearTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'happy-new-year';
    }

    /**
     * @param  array{int, int, int}  $logo
     * @param  array{int, int, int}  $picture
     */
    #[Test]
    #[DataProvider('images')]
    public function it_shows_the_images_in_the_center(int $screen, array $logo, array $picture): void
    {
        $this->browse(function (Browser $browser) use ($screen, $logo, $picture): void {
            $this->viewport($browser, $screen)->visit('/');

            /** @var list<list<int>> $boxes */
            $boxes = $browser->script(<<<'JS'
                const boxes = [...document.images].map((image) => image.getBoundingClientRect());

                return boxes.map((box) => [box.left, box.width, box.height].map(Math.round));
                JS)[0];

            $this->assertSame([$logo, $picture], $boxes);
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_centers_all_of_the_text(int $screen): void
    {
        $this->browse(function (Browser $browser) use ($screen): void {
            $this->viewport($browser, $screen)->visit('/');

            /** @var list<int> $centers */
            $centers = $browser->script(<<<'JS'
                return [...document.querySelectorAll('td[align="center"] > div')].map((text) => {
                    const range = document.createRange();

                    range.selectNodeContents(text);

                    const box = range.getBoundingClientRect();

                    return Math.round((box.left + box.right) / 2);
                });
                JS)[0];

            $this->assertCount(5, $centers);

            foreach ($centers as $center) {
                $this->assertEqualsWithDelta($screen / 2, $center, 3);
            }
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_shows_the_message_on_one_white_panel(int $screen): void
    {
        $this->browse(function (Browser $browser) use ($screen): void {
            $this->viewport($browser, $screen)->visit('/');

            /** @var array{int, list<int>} $panel */
            $panel = $browser->script(<<<'JS'
                const [greeting, message] = [...document.querySelectorAll('body > div > div[style*="#ffffff"]')]
                    .map((section) => section.getBoundingClientRect());

                return [Math.round(message.top - greeting.bottom), [greeting.width, message.width].map(Math.round)];
                JS)[0];

            $this->assertSame([0, [$screen, $screen]], $panel);
        });
    }

    /**
     * Screens, with the left edge, width and height of the logo and the picture.
     *
     * @return array<string, array{int, array{int, int, int}, array{int, int, int}}>
     */
    public static function images(): array
    {
        return [
            'as wide as the email' => [600, [260, 80, 80], [25, 550, 400]],
            'phone' => [360, [140, 80, 80], [25, 310, 225]],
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
