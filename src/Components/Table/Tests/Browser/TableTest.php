<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Table\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TestCase;
use Illuminate\Support\Arr;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class TableTest extends TestCase
{
    #[Override]
    protected function mail(): string
    {
        return <<<'BLADE'
            <x-mjml lang="en">
                <x-mj-head>
                    <x-mj-attributes>
                        <x-mj-table font-family="Arial, sans-serif" padding="0" />
                    </x-mj-attributes>
                </x-mj-head>
                <x-mj-body>
                    <x-mj-section padding="0">
                        <x-mj-column>
                            <x-mj-table css-class="default" padding="10px 25px">
                                <tr><th>Item</th><th>Price</th></tr>
                                <tr><td>Lorem ipsum</td><td>$10.00</td></tr>
                            </x-mj-table>
                            <x-mj-table css-class="left" width="100px"><tr><td>Left</td></tr></x-mj-table>
                            <x-mj-table css-class="center" align="center" width="100px"><tr><td>Center</td></tr></x-mj-table>
                            <x-mj-table css-class="right" align="right" width="100px"><tr><td>Right</td></tr></x-mj-table>
                        </x-mj-column>
                        <x-mj-column>
                            <x-mj-table css-class="half" width="50%"><tr><td>Half</td></tr></x-mj-table>
                            <x-mj-table css-class="full"><tr><td>Full</td></tr></x-mj-table>
                            <x-mj-table css-class="auto" width="auto"><tr><td>Auto</td></tr></x-mj-table>
                        </x-mj-column>
                    </x-mj-section>
                    <x-mj-section padding="0">
                        <x-mj-column>
                            <x-mj-table
                                css-class="styled"
                                border="5px solid #ff0000"
                                color="#1d3557"
                                container-background-color="#00ff00"
                                font-size="20px"
                                line-height="30px"
                                padding="10px"
                            >
                                <tr><td>Freddie</td></tr>
                            </x-mj-table>
                            <x-mj-table css-class="padded" cellpadding="10"><tr><td>One</td><td>Two</td></tr></x-mj-table>
                            <x-mj-table css-class="spaced" cellspacing="10"><tr><td>One</td><td>Two</td></tr></x-mj-table>
                            <x-mj-table css-class="joined"><tr><td>One</td><td>Two</td></tr></x-mj-table>
                            <x-mj-table css-class="fixed" table-layout="fixed">
                                <tr><td>Lorem ipsum dolor sit amet</td><td>1</td></tr>
                            </x-mj-table>
                            <x-mj-table css-class="fitted">
                                <tr><td>Lorem ipsum dolor sit amet</td><td>1</td></tr>
                            </x-mj-table>
                            <x-mj-table css-class="long" line-height="20px">
                                <tr>
                                    <td>Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor</td>
                                    <td align="right">$10.00</td>
                                </tr>
                            </x-mj-table>
                        </x-mj-column>
                    </x-mj-section>
                </x-mj-body>
            </x-mjml>
            BLADE;
    }

    #[Test]
    public function it_shows_its_rows(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/')
                ->assertSeeIn('.default tr:first-child th:last-child', 'Price')
                ->assertSeeIn('.default tr:last-child td:first-child', 'Lorem ipsum');
        });
    }

    /**
     * @param  array<string, array{int, int}>  $expected
     */
    #[Test]
    #[DataProvider('screens')]
    public function it_takes_its_place_on_every_screen(int $width, array $expected): void
    {
        $this->browse(function (Browser $browser) use ($width, $expected): void {
            $this->viewport($browser, $width)->visit('/');

            foreach ($expected as $selector => $box) {
                $this->assertSame($box, Arr::take($this->box($browser, "{$selector} table"), 2), $selector);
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
    #[DataProvider('alignments')]
    public function it_keeps_its_text_on_the_left(string $selector): void
    {
        $this->browse(function (Browser $browser) use ($selector): void {
            $browser->visit('/');

            $this->assertSame('start', $this->style($browser, "{$selector} table td", 'textAlign'));
        });
    }

    #[Test]
    public function it_styles_the_table(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            $this->assertSame(
                ['rgb(29, 53, 87)', 'Arial, sans-serif', '20px', '30px'],
                Arr::map([
                    'color', 'fontFamily', 'fontSize', 'lineHeight',
                ], fn (string $property): string => $this->style($browser, '.styled table td', $property)),
            );
            $this->assertSame('5px solid rgb(255, 0, 0)', $this->style($browser, '.styled table', 'border'));
            $this->assertSame('rgb(0, 255, 0)', $this->style($browser, '.styled', 'backgroundColor'));
        });
    }

    #[Test]
    public function it_pads_its_cells(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            $this->assertSame('10px', $this->style($browser, '.padded table td', 'padding'));
            $this->assertSame(42, $this->box($browser, '.padded table')[2]);
        });
    }

    #[Test]
    #[DataProvider('gaps')]
    public function it_puts_space_between_its_cells(string $selector, int $expected): void
    {
        $this->browse(function (Browser $browser) use ($selector, $expected): void {
            $this->viewport($browser, 600)->visit('/');

            [$left, $width] = $this->box($browser, "{$selector} table td:first-child");
            [$next] = $this->box($browser, "{$selector} table td:last-child");

            $this->assertSame($expected, $left);
            $this->assertEqualsWithDelta($expected, $next - $left - $width, 1);
        });
    }

    #[Test]
    public function it_gives_its_columns_equal_widths(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $this->assertSame(300, $this->box($browser, '.fixed table td:first-child')[1]);
            $this->assertGreaterThan(300, $this->box($browser, '.fitted table td:first-child')[1]);
        });
    }

    #[Test]
    public function it_is_as_wide_as_its_text(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            [$left, $width] = $this->box($browser, '.auto table');

            $this->assertSame(300, $left);
            $this->assertGreaterThan(10, $width);
            $this->assertLessThan(100, $width);
        });
    }

    #[Test]
    public function it_wraps_onto_more_lines_on_a_phone(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');
            $this->assertSame(20, $this->box($browser, '.long table')[2]);

            $this->viewport($browser, 360)->visit('/');
            $this->assertSame(40, $this->box($browser, '.long table')[2]);
        });
    }

    /**
     * Screens, with the left edge and width of each table.
     *
     * @return array<string, array{int, array<string, array{int, int}>}>
     */
    public static function screens(): array
    {
        return [
            'as wide as the email' => [600, [
                '.default' => [25, 250],
                '.left' => [0, 100],
                '.center' => [100, 100],
                '.right' => [200, 100],
                '.half' => [300, 150],
                '.full' => [300, 300],
                '.styled' => [10, 580],
            ]],
            'phone' => [360, [
                '.default' => [25, 310],
                '.left' => [0, 100],
                '.center' => [130, 100],
                '.right' => [260, 100],
                '.half' => [0, 180],
                '.full' => [0, 360],
                '.styled' => [10, 340],
            ]],
        ];
    }

    /**
     * Tables at each place in the column.
     *
     * @return array<string, array{string}>
     */
    public static function alignments(): array
    {
        return [
            'left' => ['.left'],
            'center' => ['.center'],
            'right' => ['.right'],
        ];
    }

    /**
     * Tables, with the space between their cells.
     *
     * @return array<string, array{string, int}>
     */
    public static function gaps(): array
    {
        return [
            'cell spacing' => ['.spaced', 10],
            'no cell spacing' => ['.joined', 0],
        ];
    }

    /**
     * Left edge, width and height of an element, in pixels.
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
