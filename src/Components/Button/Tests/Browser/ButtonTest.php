<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Button\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TestCase;
use Illuminate\Support\Arr;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ButtonTest extends TestCase
{
    #[Override]
    protected function mail(): string
    {
        return <<<'BLADE'
            <x-mjml lang="en">
                <x-mj-head>
                    <x-mj-attributes>
                        <x-mj-button font-family="Arial, sans-serif" href="https://example.com" padding="0" />
                    </x-mj-attributes>
                </x-mj-head>
                <x-mj-body>
                    <x-mj-section padding="0">
                        <x-mj-column>
                            <x-mj-button css-class="default" padding="10px 25px">Hello John Doe</x-mj-button>
                            <x-mj-button css-class="left" align="left" width="100px">Left</x-mj-button>
                            <x-mj-button css-class="center" width="100px">Center</x-mj-button>
                            <x-mj-button css-class="right" align="right" width="100px">Right</x-mj-button>
                        </x-mj-column>
                        <x-mj-column>
                            <x-mj-button css-class="half" width="50%">Half</x-mj-button>
                            <x-mj-button css-class="full" width="100%">Full</x-mj-button>
                            <x-mj-button css-class="tall" height="80px" vertical-align="bottom" width="100px">Tall</x-mj-button>
                            <x-mj-button css-class="bordered" border="5px solid #ff0000" width="200px">Border</x-mj-button>
                        </x-mj-column>
                    </x-mj-section>
                    <x-mj-section padding="0">
                        <x-mj-column>
                            <x-mj-button
                                css-class="styled"
                                background-color="#1d3557"
                                border-radius="8px"
                                color="#ffff00"
                                container-background-color="#00ff00"
                                font-size="20px"
                                font-style="italic"
                                font-weight="700"
                                inner-padding="20px 30px"
                                letter-spacing="2px"
                                line-height="30px"
                                padding="10px"
                                text-decoration="underline"
                                text-transform="uppercase"
                            >
                                Freddie
                            </x-mj-button>
                            <x-mj-button css-class="plain" href="">Lorem ipsum</x-mj-button>
                            <x-mj-button css-class="long" line-height="20px">
                                Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor
                            </x-mj-button>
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
    public function it_is_as_wide_as_its_text_in_the_middle_of_the_column(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            [$left, $width] = $this->box($browser, '.default table');

            $this->assertLessThan(250, $width);
            $this->assertGreaterThan(50, $width);
            $this->assertEqualsWithDelta(300, $left * 2 + $width, 1);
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
    public function it_styles_the_button(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            $this->assertSame(
                [
                    'rgb(29, 53, 87)', '8px', 'rgb(255, 255, 0)', '20px', 'italic', '700', '20px 30px', '2px', '30px',
                    'underline', 'uppercase',
                ],
                Arr::map([
                    'backgroundColor', 'borderRadius', 'color', 'fontSize', 'fontStyle', 'fontWeight', 'padding',
                    'letterSpacing', 'lineHeight', 'textDecorationLine', 'textTransform',
                ], fn (string $property): string => $this->style($browser, '.styled a', $property)),
            );
            $this->assertSame('rgb(0, 255, 0)', $this->style($browser, '.styled', 'backgroundColor'));
            $this->assertSame('5px solid rgb(255, 0, 0)', $this->style($browser, '.bordered table td', 'border'));
        });
    }

    #[Test]
    public function it_is_as_high_as_its_text_and_padding(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            $this->assertSame(70, $this->box($browser, '.styled a')[2]);
            $this->assertSame(70, $this->box($browser, '.styled table')[2]);
        });
    }

    #[Test]
    public function it_takes_its_height(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            $this->assertSame(80, $this->box($browser, '.tall table')[2]);
            $this->assertLessThan(40, $this->box($browser, '.tall a')[2]);
        });
    }

    #[Test]
    #[DataProvider('links')]
    public function it_opens_the_link_from_its_edges(string $selector, bool $expected): void
    {
        $this->browse(function (Browser $browser) use ($selector, $expected): void {
            $browser->visit('/');

            $this->assertSame($expected, $browser->script(<<<JS
                const box = document.querySelector('{$selector} table').getBoundingClientRect();
                const edge = document.elementFromPoint(box.left + 8, box.top + box.height / 2);

                return edge.closest('a')?.href === 'https://example.com/';
                JS)[0]);
        });
    }

    #[Test]
    public function it_shows_a_button_without_a_link(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/')
                ->assertSeeIn('.plain p', 'Lorem ipsum')
                ->assertMissing('.plain a');

            $this->assertSame('0px', $this->style($browser, '.plain p', 'marginTop'));
        });
    }

    #[Test]
    public function it_wraps_onto_more_lines_on_a_phone(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');
            $this->assertSame(40, $this->box($browser, '.long a')[2]);

            $this->viewport($browser, 360)->visit('/');
            $this->assertSame(60, $this->box($browser, '.long a')[2]);
        });
    }

    /**
     * Screens, with the left edge and width of each button.
     *
     * @return array<string, array{int, array<string, array{int, int}>}>
     */
    public static function screens(): array
    {
        return [
            'as wide as the email' => [600, [
                '.left' => [0, 100],
                '.center' => [100, 100],
                '.right' => [200, 100],
                '.half' => [375, 150],
                '.full' => [300, 300],
                '.tall' => [400, 100],
                '.bordered' => [350, 200],
            ]],
            'phone' => [360, [
                '.left' => [0, 100],
                '.center' => [130, 100],
                '.right' => [260, 100],
                '.half' => [90, 180],
                '.full' => [0, 360],
                '.tall' => [130, 100],
                '.bordered' => [80, 200],
            ]],
        ];
    }

    /**
     * Buttons, and whether their left edge opens the link.
     *
     * @return array<string, array{string, bool}>
     */
    public static function links(): array
    {
        return [
            'no width' => ['.default', true],
            'width in pixels' => ['.center', true],
            'width in percent' => ['.full', false],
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
