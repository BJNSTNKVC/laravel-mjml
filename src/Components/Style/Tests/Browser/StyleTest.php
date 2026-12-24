<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Style\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class StyleTest extends TestCase
{
    #[Override]
    protected function mail(): string
    {
        return <<<'BLADE'
            <x-mjml lang="en">
                <x-mj-head>
                    <x-mj-style>
                        .name { color: #e63946; }
                        @media only screen and (max-width: 480px) {
                            .intro div { font-size: 20px !important; }
                            .button { width: 100% !important; }
                        }
                    </x-mj-style>
                    <x-mj-style inline="inline">
                        :root { --brand: #1d3557; }
                        .intro div { font-size: 24px !important; line-height: 2; }
                        .button { background-color: var(--brand); height: 40px; width: 200px; }
                    </x-mj-style>
                </x-mj-head>
                <x-mj-body>
                    <x-mj-section padding="0">
                        <x-mj-column>
                            <x-mj-text css-class="intro" padding="0">Hello <b class="name">John Doe</b></x-mj-text>
                            <x-mj-raw>
                                <tr>
                                    <td>
                                        <div class="button"></div>
                                    </td>
                                </tr>
                            </x-mj-raw>
                        </x-mj-column>
                    </x-mj-section>
                </x-mj-body>
            </x-mjml>
            BLADE;
    }

    /**
     * @param  array<string, array<string, string>>  $expected
     */
    #[Test]
    #[DataProvider('screens')]
    public function it_styles_elements(int $width, bool $stylesheets, array $expected): void
    {
        $this->browse(function (Browser $browser) use ($width, $stylesheets, $expected): void {
            $this->viewport($browser, $width)->visit('/');

            if (! $stylesheets) {
                $browser->script('document.querySelectorAll("style").forEach((style) => style.remove());');
            }

            foreach ($expected as $selector => $styles) {
                foreach ($styles as $property => $value) {
                    $this->assertSame($value, $this->style($browser, $selector, $property), "{$selector} {$property}");
                }
            }
        });
    }

    /**
     * Screens, whether they read stylesheets and the styles they show.
     *
     * @return array<string, array{int, bool, array<string, array<string, string>>}>
     */
    public static function screens(): array
    {
        $shared = ['background-color' => 'rgb(29, 53, 87)', 'height' => '40px'];

        return [
            'as wide as the email' => [600, true, [
                '.name' => ['color' => 'rgb(230, 57, 70)'],
                '.intro div' => ['font-size' => '24px'],
                '.button' => [...$shared, 'width' => '200px'],
            ]],
            'phone' => [375, true, [
                '.name' => ['color' => 'rgb(230, 57, 70)'],
                '.intro div' => ['font-size' => '20px'],
                '.button' => [...$shared, 'width' => '375px'],
            ]],
            'client without stylesheets' => [600, false, [
                '.name' => ['color' => 'rgb(0, 0, 0)'],
                '.intro div' => ['font-size' => '24px'],
                '.button' => [...$shared, 'width' => '200px'],
            ]],
        ];
    }

    /**
     * Value of a property as the browser shows it.
     */
    private function style(Browser $browser, string $selector, string $property): string
    {
        /** @var string $value */
        $value = $browser->script("return getComputedStyle(document.querySelector('{$selector}')).getPropertyValue('{$property}');")[0];

        return $value;
    }
}
