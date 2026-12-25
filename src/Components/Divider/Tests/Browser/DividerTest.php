<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Divider\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class DividerTest extends TestCase
{
    #[Override]
    protected function mail(): string
    {
        return <<<'BLADE'
            <x-mjml lang="en">
                <x-mj-body>
                    <x-mj-section padding="0">
                        <x-mj-column>
                            <x-mj-divider css-class="default" />
                            <x-mj-divider css-class="left" align="left" padding="0" width="50%" />
                            <x-mj-divider css-class="center" padding="0" width="50%" />
                            <x-mj-divider css-class="right" align="right" padding="0" width="50%" />
                        </x-mj-column>
                        <x-mj-column>
                            <x-mj-divider css-class="fixed" align="right" width="100px" />
                            <x-mj-divider
                                css-class="styled"
                                border-color="#ff0000"
                                border-style="dashed"
                                border-width="1px"
                                container-background-color="#00ff00"
                                padding="5px 10px"
                                padding-top="15px"
                            />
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
    public function it_draws_the_line_on_every_screen(int $width, array $expected): void
    {
        $this->browse(function (Browser $browser) use ($width, $expected): void {
            $this->viewport($browser, $width)->visit('/');

            foreach ($expected as $selector => $box) {
                $this->assertSame($box, $this->box($browser, "{$selector} p"), $selector);
            }
        });
    }

    #[Test]
    public function it_draws_the_line_with_its_border(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            $this->assertSame('4px solid rgb(0, 0, 0)', $this->style($browser, '.default p', 'borderTop'));
            $this->assertSame('1px dashed rgb(255, 0, 0)', $this->style($browser, '.styled p', 'borderTop'));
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
    public function it_takes_up_no_more_than_the_line_and_its_padding(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            $this->assertSame(24, $this->box($browser, '.default')[2]);
            $this->assertSame(4, $this->box($browser, '.left')[2]);
            $this->assertSame(21, $this->box($browser, '.styled')[2]);
        });
    }

    /**
     * Screens, with the left edge, width and height of each line.
     *
     * @return array<string, array{int, array<string, array{int, int, int}>}>
     */
    public static function screens(): array
    {
        return [
            'as wide as the email' => [600, [
                '.default' => [25, 250, 4],
                '.left' => [0, 150, 4],
                '.center' => [75, 150, 4],
                '.right' => [150, 150, 4],
                '.fixed' => [475, 100, 4],
                '.styled' => [310, 280, 1],
            ]],
            'phone' => [360, [
                '.default' => [25, 310, 4],
                '.left' => [0, 180, 4],
                '.center' => [90, 180, 4],
                '.right' => [180, 180, 4],
                '.fixed' => [235, 100, 4],
                '.styled' => [10, 340, 1],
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
