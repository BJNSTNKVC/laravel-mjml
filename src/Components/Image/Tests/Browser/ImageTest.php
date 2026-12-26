<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Image\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ImageTest extends TestCase
{
    /**
     * Gray image, 400 pixels wide and 200 high.
     */
    private const string PHOTO = 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22400%22 height=%22200%22%3E%3Crect width=%22400%22 height=%22200%22 fill=%22%23cccccc%22/%3E%3C/svg%3E';

    #[Override]
    protected function mail(): string
    {
        $photo = self::PHOTO;

        return <<<BLADE
            <x-mjml lang="en">
                <x-mj-head>
                    <x-mj-attributes>
                        <x-mj-image src="{$photo}" />
                    </x-mj-attributes>
                </x-mj-head>
                <x-mj-body>
                    <x-mj-section padding="0">
                        <x-mj-column>
                            <x-mj-image css-class="default" />
                            <x-mj-image css-class="edge" padding="0" />
                            <x-mj-image css-class="left" align="left" padding="0" width="100px" />
                            <x-mj-image css-class="center" padding="0" width="100px" />
                            <x-mj-image css-class="right" align="right" padding="0" width="100px" />
                        </x-mj-column>
                        <x-mj-column>
                            <x-mj-image css-class="fluid" fluid-on-mobile="true" padding="0" width="100px" />
                            <x-mj-image css-class="stretched" height="20px" padding="0" width="100px" />
                            <x-mj-image css-class="limited" max-height="20px" padding="0" width="100px" />
                            <x-mj-image
                                css-class="styled"
                                border="5px solid #ff0000"
                                border-radius="8px"
                                container-background-color="#00ff00"
                                href="https://example.com"
                                padding="10px"
                            />
                        </x-mj-column>
                    </x-mj-section>
                    <x-mj-section padding="0">
                        <x-mj-column>
                            <x-mj-image css-class="wide" width="800px" />
                        </x-mj-column>
                    </x-mj-section>
                </x-mj-body>
            </x-mjml>
            BLADE;
    }

    /**
     * @param  array<string, array{int, int, int}>  $expected
     */
    #[Test]
    #[DataProvider('screens')]
    public function it_fits_the_image_to_every_screen(int $width, array $expected): void
    {
        $this->browse(function (Browser $browser) use ($width, $expected): void {
            $this->viewport($browser, $width)->visit('/');

            foreach ($expected as $selector => $box) {
                $this->assertSame($box, $this->box($browser, "{$selector} img"), $selector);
            }
        });
    }

    #[Test]
    public function it_never_makes_the_email_wider_than_the_screen(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 320)->visit('/');

            $this->assertSame(320, $browser->script('return document.documentElement.scrollWidth;')[0]);
        });
    }

    #[Test]
    public function it_draws_a_border_around_the_image(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            $this->assertSame('0px', $this->style($browser, '.default img', 'borderTopWidth'));
            $this->assertSame('5px solid rgb(255, 0, 0)', $this->style($browser, '.styled img', 'border'));
            $this->assertSame('8px', $this->style($browser, '.styled img', 'borderRadius'));
        });
    }

    #[Test]
    public function it_shows_the_color_behind_it(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            $this->assertSame('rgb(0, 255, 0)', $this->style($browser, '.styled', 'backgroundColor'));
        });
    }

    #[Test]
    public function it_leaves_no_gap_below_the_image(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            $this->assertSame($this->box($browser, '.edge img')[2], $this->box($browser, '.edge')[2]);
            $this->assertSame($this->box($browser, '.styled img')[2] + 20, $this->box($browser, '.styled')[2]);
        });
    }

    #[Test]
    public function it_links_the_whole_image(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            $this->assertSame('https://example.com/', $browser->script(<<<'JS'
                const box = document.querySelector('.styled img').getBoundingClientRect();

                return document.elementFromPoint(box.left + 20, box.bottom - 20).closest('a').href;
                JS)[0]);
        });
    }

    /**
     * Screens, with the left edge, width and height of each image.
     *
     * @return array<string, array{int, array<string, array{int, int, int}>}>
     */
    public static function screens(): array
    {
        return [
            'as wide as the email' => [600, [
                '.default' => [25, 250, 125],
                '.edge' => [0, 300, 150],
                '.left' => [0, 100, 50],
                '.center' => [100, 100, 50],
                '.right' => [200, 100, 50],
                '.fluid' => [400, 100, 50],
                '.stretched' => [400, 100, 20],
                '.limited' => [400, 100, 20],
                '.wide' => [25, 550, 275],
            ]],
            'at the breakpoint' => [480, [
                '.default' => [25, 190, 95],
                '.edge' => [0, 240, 120],
                '.fluid' => [310, 100, 50],
            ]],
            'below the breakpoint' => [479, [
                '.fluid' => [0, 479, 240],
            ]],
            'phone' => [360, [
                '.left' => [0, 100, 50],
                '.center' => [130, 100, 50],
                '.right' => [260, 100, 50],
                '.fluid' => [0, 360, 180],
                '.wide' => [25, 310, 155],
            ]],
        ];
    }

    /**
     * Left edge, width and height of an element, in whole pixels.
     *
     * @return array{int, int, int}
     */
    private function box(Browser $browser, string $selector): array
    {
        /** @var array{int, int, int} $box */
        $box = $browser->script(<<<JS
            const box = document.querySelector('{$selector}').getBoundingClientRect();

            return [Math.round(box.left), Math.round(box.width), Math.round(box.height)];
            JS)[0];

        return $box;
    }

    /**
     * Style of an element once rendered.
     */
    private function style(Browser $browser, string $selector, string $property): string
    {
        /** @var string $style */
        $style = $browser->script("return getComputedStyle(document.querySelector('{$selector}')).{$property};")[0];

        return $style;
    }
}
