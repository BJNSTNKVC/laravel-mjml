<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Spacer\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TestCase;
use Illuminate\Support\Arr;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class SpacerTest extends TestCase
{
    #[Override]
    protected function mail(): string
    {
        return <<<'BLADE'
            <x-mjml lang="en">
                <x-mj-body>
                    <x-mj-section padding="0">
                        <x-mj-column>
                            <x-mj-text css-class="above" padding="0">Hello John Doe</x-mj-text>
                            <x-mj-spacer css-class="default" />
                            <x-mj-text css-class="below" padding="0">Lorem ipsum</x-mj-text>
                        </x-mj-column>
                        <x-mj-column>
                            <x-mj-spacer css-class="tall" height="50px" />
                            <x-mj-spacer css-class="tiny" height="1px" />
                            <x-mj-spacer css-class="none" height="0" />
                            <x-mj-spacer css-class="percent" height="50%" />
                            <x-mj-spacer
                                css-class="padded"
                                container-background-color="#ff0000"
                                height="30px"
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
     * @param  array<string, array{int, int}>  $expected
     */
    #[Test]
    #[DataProvider('screens')]
    public function it_keeps_its_height_on_every_screen(int $width, array $expected): void
    {
        $this->browse(function (Browser $browser) use ($width, $expected): void {
            $this->viewport($browser, $width)->visit('/');

            foreach ($expected as $selector => $size) {
                $this->assertSame($size, Arr::take($this->box($browser, $selector), 2), $selector);
            }
        });
    }

    #[Test]
    public function it_separates_what_is_above_and_below(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            [, $height, $top] = $this->box($browser, '.above');

            $this->assertSame(20, $this->box($browser, '.below')[2] - $top - $height);
        });
    }

    #[Test]
    public function it_shows_the_color_behind_it(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            $this->assertSame('rgb(255, 0, 0)', $this->style($browser, '.padded', 'backgroundColor'));
        });
    }

    /**
     * Screens, with the width and height of each cell.
     *
     * @return array<string, array{int, array<string, array{int, int}>}>
     */
    public static function screens(): array
    {
        return [
            'as wide as the email' => [600, [
                '.default' => [300, 20],
                '.tall' => [300, 50],
                '.tiny' => [300, 1],
                '.none' => [300, 0],
                '.percent' => [300, 0],
                '.padded' => [300, 50],
            ]],
            'phone' => [375, [
                '.default' => [375, 20],
                '.tall' => [375, 50],
                '.tiny' => [375, 1],
                '.none' => [375, 0],
                '.percent' => [375, 0],
                '.padded' => [375, 50],
            ]],
        ];
    }

    /**
     * Width, height and top edge of an element, in whole pixels.
     *
     * @return array{int, int, int}
     */
    private function box(Browser $browser, string $selector): array
    {
        /** @var array{int, int, int} $box */
        $box = $browser->script(<<<JS
            const box = document.querySelector('{$selector}').getBoundingClientRect();

            return [Math.round(box.width), Math.round(box.height), Math.round(box.top)];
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
