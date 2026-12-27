<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Text\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TestCase;
use Illuminate\Support\Arr;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class TextTest extends TestCase
{
    #[Override]
    protected function mail(): string
    {
        return <<<'BLADE'
            <x-mjml lang="en">
                <x-mj-body>
                    <x-mj-section padding="0">
                        <x-mj-column>
                            <x-mj-text css-class="first">Hello John Doe</x-mj-text>
                        </x-mj-column>
                        <x-mj-column>
                            <x-mj-text css-class="second" padding="0 10px">Lorem ipsum</x-mj-text>
                        </x-mj-column>
                    </x-mj-section>
                    <x-mj-section padding="0">
                        <x-mj-column>
                            <x-mj-text
                                css-class="styled"
                                align="center"
                                color="#ff0000"
                                container-background-color="#f4f4f4"
                                font-family="Arial, sans-serif"
                                font-size="20px"
                                font-style="italic"
                                font-weight="700"
                                letter-spacing="2px"
                                line-height="30px"
                                text-decoration="underline"
                                text-transform="uppercase"
                            >
                                Dolor sit amet
                            </x-mj-text>
                            <x-mj-text css-class="tall" height="100px">Freddie</x-mj-text>
                            <x-mj-text css-class="long" line-height="20px">
                                Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt
                                ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation.
                            </x-mj-text>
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
                ->assertSeeIn('.first > div', 'Hello John Doe')
                ->assertSeeIn('.second > div', 'Lorem ipsum');
        });
    }

    /**
     * @param  array<string, array{int, int}>  $expected
     */
    #[Test]
    #[DataProvider('screens')]
    public function it_fills_its_column_less_the_padding(int $width, array $expected): void
    {
        $this->browse(function (Browser $browser) use ($width, $expected): void {
            $this->viewport($browser, $width)->visit('/');

            foreach ($expected as $selector => $box) {
                $this->assertSame($box, Arr::take($this->box($browser, "{$selector} > div"), 2), $selector);
            }
        });
    }

    #[Test]
    public function it_styles_its_text(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            $this->assertSame(
                [
                    'center', 'rgb(255, 0, 0)', 'Arial, sans-serif', '20px', 'italic', '700', '2px', '30px',
                    'underline', 'uppercase',
                ],
                Arr::map([
                    'textAlign', 'color', 'fontFamily', 'fontSize', 'fontStyle', 'fontWeight', 'letterSpacing',
                    'lineHeight', 'textDecorationLine', 'textTransform',
                ], fn (string $property): string => $this->style($browser, '.styled > div', $property)),
            );
            $this->assertSame('rgb(244, 244, 244)', $this->style($browser, '.styled', 'backgroundColor'));
        });
    }

    #[Test]
    public function it_keeps_the_default_font_size_and_line_height(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            $this->assertSame('13px', $this->style($browser, '.first > div', 'fontSize'));
            $this->assertSame(13, $this->box($browser, '.first > div')[3]);
        });
    }

    #[Test]
    public function it_takes_its_height(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            $this->assertSame(100, $this->box($browser, '.tall > div')[3]);
        });
    }

    #[Test]
    public function it_wraps_onto_more_lines_on_a_phone(): void
    {
        $this->browse(function (Browser $browser): void {
            $desktop = $this->box($this->viewport($browser, 600)->visit('/'), '.long > div')[3];
            $phone = $this->box($this->viewport($browser, 375)->visit('/'), '.long > div')[3];

            $this->assertSame(0, $desktop % 20);
            $this->assertGreaterThan($desktop, $phone);
        });
    }

    /**
     * Screens, with the left edge and width of each text.
     *
     * @return array<string, array{int, array<string, array{int, int}>}>
     */
    public static function screens(): array
    {
        return [
            'as wide as the email' => [600, [
                '.first' => [25, 250],
                '.second' => [310, 280],
                '.styled' => [25, 550],
            ]],
            'phone' => [375, [
                '.first' => [25, 325],
                '.second' => [10, 355],
                '.styled' => [25, 325],
            ]],
        ];
    }

    /**
     * Left edge, width, top edge and height of an element, in whole pixels.
     *
     * @return array{int, int, int, int}
     */
    private function box(Browser $browser, string $selector): array
    {
        /** @var array{int, int, int, int} $box */
        $box = $browser->script(<<<JS
            const box = document.querySelector('{$selector}').getBoundingClientRect();

            return [Math.round(box.left), Math.round(box.width), Math.round(box.top), Math.round(box.height)];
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
