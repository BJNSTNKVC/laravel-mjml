<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Accordion\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class AccordionTest extends TestCase
{
    #[Override]
    protected function mail(): string
    {
        return <<<'BLADE'
            <x-mjml lang="en">
                <x-mj-body>
                    <x-mj-section padding="0">
                        <x-mj-column>
                            <x-mj-accordion padding="0">
                                <x-mj-accordion-element css-class="first">
                                    <x-mj-accordion-title css-class="title">Lorem ipsum</x-mj-accordion-title>
                                    <x-mj-accordion-text css-class="text">Dolor sit amet</x-mj-accordion-text>
                                </x-mj-accordion-element>
                                <x-mj-accordion-element css-class="second" icon-height="20px" icon-position="left" icon-width="20px">
                                    <x-mj-accordion-title css-class="title">Consectetur</x-mj-accordion-title>
                                    <x-mj-accordion-text css-class="text">Adipiscing elit</x-mj-accordion-text>
                                </x-mj-accordion-element>
                            </x-mj-accordion>
                        </x-mj-column>
                    </x-mj-section>
                </x-mj-body>
            </x-mjml>
            BLADE;
    }

    #[Test]
    #[DataProvider('widths')]
    public function it_only_shows_the_titles_at_first(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            foreach (['.first', '.second'] as $element) {
                $this->assertTrue($this->isShown($browser, "{$element} .title"));
                $this->assertFalse($this->isShown($browser, "{$element} .text"));
                $this->assertFalse($this->isShown($browser, "{$element} input"));
                $this->assertTrue($this->isShown($browser, "{$element} .mj-accordion-more"));
                $this->assertFalse($this->isShown($browser, "{$element} .mj-accordion-less"));
            }
        });
    }

    #[Test]
    #[DataProvider('widths')]
    public function it_opens_and_closes_an_element_with_its_title(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/')->click('.first .title');

            $this->assertTrue($this->isShown($browser, '.first .text'));
            $this->assertFalse($this->isShown($browser, '.first .mj-accordion-more'));
            $this->assertTrue($this->isShown($browser, '.first .mj-accordion-less'));
            $this->assertFalse($this->isShown($browser, '.second .text'));

            $browser->click('.second .mj-accordion-more');

            $this->assertTrue($this->isShown($browser, '.first .text'));
            $this->assertTrue($this->isShown($browser, '.second .text'));

            $browser->click('.first .title');

            $this->assertFalse($this->isShown($browser, '.first .text'));
            $this->assertTrue($this->isShown($browser, '.first .mj-accordion-more'));
        });
    }

    #[Test]
    public function it_shows_everything_without_its_styles(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 375)->visit('/');
            $browser->script("document.querySelectorAll('style').forEach((style) => style.remove());");

            foreach (['.first', '.second'] as $element) {
                $this->assertTrue($this->isShown($browser, "{$element} .title"));
                $this->assertTrue($this->isShown($browser, "{$element} .text"));
                $this->assertFalse($this->isShown($browser, "{$element} input"));
                $this->assertFalse($this->isShown($browser, "{$element} .mj-accordion-more"));
                $this->assertFalse($this->isShown($browser, "{$element} .mj-accordion-less"));
            }
        });
    }

    #[Test]
    #[DataProvider('widths')]
    public function it_fills_the_column(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame($width, $this->box($browser, '.mj-accordion')['width']);
            $this->assertSame($width, $browser->script('return document.documentElement.scrollWidth;')[0]);
        });
    }

    #[Test]
    public function it_puts_the_icon_next_to_the_title(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $this->assertGreaterThan(
                $this->box($browser, '.first .title')['left'],
                $this->box($browser, '.first .mj-accordion-more')['left'],
            );
            $this->assertLessThan(
                $this->box($browser, '.second .title')['left'],
                $this->box($browser, '.second .mj-accordion-more')['left'],
            );
        });
    }

    #[Test]
    public function it_shows_the_icons_of_the_package_at_their_size(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $sizes = $browser->script("return [...document.querySelectorAll('.mj-accordion img')].map((icon) => icon.naturalWidth);")[0];

            $this->assertSame([192, 192, 192, 192], $sizes);
            $this->assertSame([32, 32], $this->dimensions($browser, '.first .mj-accordion-more'));
            $this->assertSame([20, 20], $this->dimensions($browser, '.second .mj-accordion-more'));
        });
    }

    /**
     * Widths of the screen.
     *
     * @return array<string, array{int}>
     */
    public static function widths(): array
    {
        return [
            'as wide as the email' => [600],
            'phone' => [375],
        ];
    }

    /**
     * Whether an element takes up space on the screen.
     */
    private function isShown(Browser $browser, string $selector): bool
    {
        $box = $this->box($browser, $selector);

        return $box['width'] > 0 && $box['height'] > 0;
    }

    /**
     * Width and height of an element.
     *
     * @return array{float|int, float|int}
     */
    private function dimensions(Browser $browser, string $selector): array
    {
        $box = $this->box($browser, $selector);

        return [$box['width'], $box['height']];
    }

    /**
     * Left edge and size of an element.
     *
     * @return array{left: float|int, width: float|int, height: float|int}
     */
    private function box(Browser $browser, string $selector): array
    {
        /** @var array{left: float|int, width: float|int, height: float|int} $box */
        $box = $browser->script(<<<JS
            const { left, width, height } = document.querySelector('{$selector}').getBoundingClientRect();

            return { left, width, height };
            JS)[0];

        return $box;
    }
}
