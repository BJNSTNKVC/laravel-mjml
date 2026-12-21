<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Column\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TestCase;
use Bjnstnkvc\Mjml\Tests\Concerns\RegistersStandIns;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ColumnTest extends TestCase
{
    use RegistersStandIns;

    /**
     * Serve the email with the stand-ins it contains.
     */
    #[Override]
    protected function defineWebRoutes($router): void
    {
        $this->setUpRegistersStandIns();

        parent::defineWebRoutes($router);
    }

    #[Override]
    protected function mail(): string
    {
        return <<<'BLADE'
            <x-mjml lang="en">
                <x-mj-body>
                    <x-mj-section padding="0">
                        @foreach(['one' => 'Hello John Doe', 'two' => 'Lorem ipsum'] as $id => $text)
                            <x-mj-column>
                                <x-mj-raw>
                                    <div id="{{ $id }}" style="height: 20px;">{{ $text }}</div>
                                </x-mj-raw>
                            </x-mj-column>
                        @endforeach
                    </x-mj-section>
                    <x-mj-section padding="0">
                        <x-mj-column width="25%">
                            <x-mj-raw>
                                <div id="narrow" style="height: 20px;"></div>
                            </x-mj-raw>
                        </x-mj-column>
                        <x-mj-column
                            css-class="padded"
                            background-color="#ff0000"
                            border-radius="10px"
                            padding="10px"
                            width="75%"
                        >
                            <x-mj-raw>
                                <div id="wide" style="height: 20px;"></div>
                            </x-mj-raw>
                        </x-mj-column>
                    </x-mj-section>
                    <x-mj-section padding="0" gutter="20px">
                        @foreach(['left', 'center', 'right'] as $id)
                            <x-mj-column width="200px">
                                <x-mj-raw>
                                    <div id="{{ $id }}" style="height: 20px;"></div>
                                </x-mj-raw>
                            </x-mj-column>
                        @endforeach
                    </x-mj-section>
                    <x-mj-section padding="0">
                        <x-mj-column>
                            <x-mj-raw>
                                <div id="tall" style="height: 60px;"></div>
                            </x-mj-raw>
                        </x-mj-column>
                        <x-mj-column vertical-align="bottom">
                            <x-mj-raw>
                                <div id="short" style="height: 20px;"></div>
                            </x-mj-raw>
                        </x-mj-column>
                    </x-mj-section>
                </x-mj-body>
            </x-mjml>
            BLADE;
    }

    #[Test]
    public function it_shows_its_contents(): void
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
    public function it_lays_out_its_contents_for_the_screen(int $width, array $expected): void
    {
        $this->browse(function (Browser $browser) use ($width, $expected): void {
            $this->viewport($browser, $width)->visit('/');

            foreach ($expected as $id => $box) {
                $this->assertSame($box, array_slice($this->box($browser, "#{$id}"), 0, 2), "#{$id}");
            }
        });
    }

    #[Test]
    public function it_stacks_on_a_phone(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 375)->visit('/');

            $this->assertSame(20, $this->box($browser, '#two')[2] - $this->box($browser, '#one')[2]);
            $this->assertSame(20, $this->box($browser, '#wide')[2] - $this->box($browser, '#narrow')[2] - 10);
        });
    }

    #[Test]
    public function it_spaces_stacked_columns_by_the_gutter(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 360)->visit('/');

            $this->assertSame(32, $this->box($browser, '#center')[2] - $this->box($browser, '#left')[2]);
            $this->assertSame(32, $this->box($browser, '#right')[2] - $this->box($browser, '#center')[2]);
        });
    }

    #[Test]
    public function it_aligns_its_contents_vertically(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $this->assertSame(40, $this->box($browser, '#short')[2] - $this->box($browser, '#tall')[2]);
        });
    }

    #[Test]
    public function it_shows_its_background(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            $this->assertSame('rgb(255, 0, 0)', $this->style($browser, '.padded td', 'backgroundColor'));
            $this->assertSame('10px', $this->style($browser, '.padded td', 'borderRadius'));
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
                'narrow' => [0, 150],
                'wide' => [160, 430],
                'left' => [0, 187],
                'center' => [207, 187],
                'right' => [414, 186],
            ]],
            'phone' => [375, [
                'one' => [0, 375],
                'two' => [0, 375],
                'narrow' => [0, 375],
                'wide' => [10, 355],
                'left' => [0, 375],
                'center' => [0, 375],
                'right' => [0, 375],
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
