<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Group\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TestCase;
use Illuminate\Support\Arr;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class GroupTest extends TestCase
{
    #[Override]
    protected function mail(): string
    {
        return <<<'BLADE'
            <x-mjml lang="en">
                <x-mj-body>
                    <x-mj-section padding="0">
                        <x-mj-group>
                            @foreach(['one' => 'Hello John Doe', 'two' => 'Lorem ipsum'] as $id => $text)
                                <x-mj-column>
                                    <x-mj-raw>
                                        <tr><td><div id="{{ $id }}" style="height: 40px; font-size: 13px; line-height: 20px;">{{ $text }}</div></td></tr>
                                    </x-mj-raw>
                                </x-mj-column>
                            @endforeach
                        </x-mj-group>
                    </x-mj-section>
                    <x-mj-section padding="0">
                        <x-mj-group css-class="colored" background-color="#ff0000" width="50%">
                            <x-mj-column width="25%">
                                <x-mj-raw><tr><td><div id="narrow" style="height: 20px;"></div></td></tr></x-mj-raw>
                            </x-mj-column>
                            <x-mj-column width="225px">
                                <x-mj-raw><tr><td><div id="wide" style="height: 20px;"></div></td></tr></x-mj-raw>
                            </x-mj-column>
                        </x-mj-group>
                        <x-mj-column>
                            <x-mj-raw><tr><td><div id="beside" style="height: 20px;"></div></td></tr></x-mj-raw>
                        </x-mj-column>
                    </x-mj-section>
                    <x-mj-section padding="0" gutter="10%">
                        <x-mj-group>
                            <x-mj-column>
                                <x-mj-raw><tr><td><div id="left" style="height: 20px;"></div></td></tr></x-mj-raw>
                            </x-mj-column>
                            <x-mj-column>
                                <x-mj-raw><tr><td><div id="right" style="height: 20px;"></div></td></tr></x-mj-raw>
                            </x-mj-column>
                        </x-mj-group>
                    </x-mj-section>
                    <x-mj-section padding="0">
                        <x-mj-group direction="rtl">
                            <x-mj-column>
                                <x-mj-raw><tr><td><div id="first" style="height: 60px;"></div></td></tr></x-mj-raw>
                            </x-mj-column>
                            <x-mj-column vertical-align="bottom">
                                <x-mj-raw><tr><td><div id="second" style="height: 20px;"></div></td></tr></x-mj-raw>
                            </x-mj-column>
                        </x-mj-group>
                    </x-mj-section>
                    <x-mj-section padding="0">
                        <x-mj-column vertical-align="middle">
                            <x-mj-raw><tr><td><div id="tall" style="height: 60px;"></div></td></tr></x-mj-raw>
                        </x-mj-column>
                        <x-mj-group vertical-align="middle">
                            <x-mj-column>
                                <x-mj-raw><tr><td><div id="short" style="height: 20px;"></div></td></tr></x-mj-raw>
                            </x-mj-column>
                        </x-mj-group>
                    </x-mj-section>
                </x-mj-body>
            </x-mjml>
            BLADE;
    }

    #[Test]
    public function it_shows_its_columns(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/')
                ->assertSeeIn('#one', 'Hello John Doe')
                ->assertSeeIn('#two', 'Lorem ipsum');
        });
    }

    /**
     * @param  array<string, array{int, int}>  $expected
     */
    #[Test]
    #[DataProvider('screens')]
    public function it_keeps_its_columns_side_by_side(int $width, array $expected): void
    {
        $this->browse(function (Browser $browser) use ($width, $expected): void {
            $this->viewport($browser, $width)->visit('/');

            foreach ($expected as $id => $box) {
                $this->assertSame($box, Arr::take($this->box($browser, "#{$id}"), 2), "#{$id}");
            }

            foreach (['one' => 'two', 'narrow' => 'wide', 'left' => 'right'] as $id => $neighbour) {
                $this->assertSame($this->box($browser, "#{$id}")[2], $this->box($browser, "#{$neighbour}")[2], "#{$id}");
            }
        });
    }

    #[Test]
    public function it_stacks_with_the_column_next_to_it_on_a_phone(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');
            $this->assertSame(0, $this->box($browser, '#beside')[2] - $this->box($browser, '#wide')[2]);

            $this->viewport($browser, 400)->visit('/');
            $this->assertSame(20, $this->box($browser, '#beside')[2] - $this->box($browser, '#wide')[2]);
        });
    }

    #[Test]
    public function it_aligns_its_columns_vertically(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 400)->visit('/');

            $this->assertSame(40, $this->box($browser, '#second')[2] - $this->box($browser, '#first')[2]);
        });
    }

    #[Test]
    public function it_is_aligned_with_the_column_next_to_it(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $this->assertSame(20, $this->box($browser, '#short')[2] - $this->box($browser, '#tall')[2]);
        });
    }

    #[Test]
    public function it_shows_its_background(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            $this->assertSame('rgb(255, 0, 0)', $this->style($browser, '.colored', 'backgroundColor'));
        });
    }

    /**
     * Screens, with the left edge and width of each element.
     *
     * @return array<string, array{int, array<string, array{int, int}>}>
     */
    public static function screens(): array
    {
        return [
            'as wide as the email' => [600, [
                'one' => [0, 300],
                'two' => [300, 300],
                'narrow' => [0, 75],
                'wide' => [75, 225],
                'beside' => [300, 300],
                'left' => [0, 270],
                'right' => [330, 270],
                'first' => [300, 300],
                'second' => [0, 300],
            ]],
            'phone' => [400, [
                'one' => [0, 200],
                'two' => [200, 200],
                'narrow' => [0, 100],
                'wide' => [100, 300],
                'beside' => [0, 400],
                'left' => [0, 180],
                'right' => [220, 180],
                'first' => [200, 200],
                'second' => [0, 200],
            ]],
        ];
    }

    /**
     * Left edge, width and top edge of an element, in whole pixels.
     *
     * @return array{int, int, int}
     */
    private function box(Browser $browser, string $selector): array
    {
        /** @var array{int, int, int} $box */
        $box = $browser->script(<<<JS
            const box = document.querySelector('{$selector}').getBoundingClientRect();

            return [Math.round(box.left), Math.round(box.width), Math.round(box.top)];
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
