<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Mjml\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TestCase;
use Bjnstnkvc\Mjml\Tests\Concerns\RegistersStandIns;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class MjmlTest extends TestCase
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
                        @foreach(['one', 'two'] as $id)
                            <x-mj-column>
                                <x-mj-raw>
                                    <tr><td><div id="{{ $id }}" style="height: 20px;"></div></td></tr>
                                </x-mj-raw>
                            </x-mj-column>
                        @endforeach
                    </x-mj-section>
                    <x-mj-section padding="0">
                        <x-mj-column>
                            <x-mj-image width="100px" />
                            <x-mj-raw>
                                <tr><td><table id="fluid" class="mj-full-width-mobile" style="width: 300px;"></table></td></tr>
                            </x-mj-raw>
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
    public function it_lays_out_the_email_for_the_screen(int $width, array $expected): void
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
                'fluid' => [0, 300, 20],
            ]],
            'at the breakpoint' => [480, [
                'one' => [0, 240, 0],
                'two' => [240, 240, 0],
                'fluid' => [0, 300, 20],
            ]],
            'below the breakpoint' => [479, [
                'one' => [0, 479, 0],
                'two' => [0, 479, 20],
                'fluid' => [0, 479, 40],
            ]],
            'phone' => [375, [
                'one' => [0, 375, 0],
                'two' => [0, 375, 20],
                'fluid' => [0, 375, 40],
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
