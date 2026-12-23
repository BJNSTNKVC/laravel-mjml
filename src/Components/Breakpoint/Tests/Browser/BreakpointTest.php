<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Breakpoint\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class BreakpointTest extends TestCase
{
    #[Override]
    protected function mail(): string
    {
        return <<<'BLADE'
            <x-mjml lang="en">
                <x-mj-head>
                    <x-mj-breakpoint width="400px" />
                </x-mj-head>
                <x-mj-body>
                    <x-mj-section padding="0">
                        @foreach(['one', 'two'] as $id)
                            <x-mj-column>
                                <x-mj-raw>
                                    <div id="{{ $id }}" style="height: 20px;"></div>
                                </x-mj-raw>
                            </x-mj-column>
                        @endforeach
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
    public function it_stacks_columns_below_its_width(int $width, array $expected): void
    {
        $this->browse(function (Browser $browser) use ($width, $expected): void {
            $this->viewport($browser, $width)->visit('/');

            foreach ($expected as $id => $box) {
                $this->assertSame($box, $this->box($browser, "#{$id}"), "#{$id}");
            }
        });
    }

    /**
     * Screens, with the left edge, width and top edge of each element.
     *
     * @return array<string, array{int, array<string, array{int, int, int}>}>
     */
    public static function screens(): array
    {
        return [
            'as wide as the email' => [600, [
                'one' => [0, 300, 0],
                'two' => [300, 300, 0],
            ]],
            'below the default breakpoint' => [470, [
                'one' => [0, 235, 0],
                'two' => [235, 235, 0],
            ]],
            'at the breakpoint' => [400, [
                'one' => [0, 200, 0],
                'two' => [200, 200, 0],
            ]],
            'below the breakpoint' => [399, [
                'one' => [0, 399, 0],
                'two' => [0, 399, 20],
            ]],
            'phone' => [375, [
                'one' => [0, 375, 0],
                'two' => [0, 375, 20],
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
}
