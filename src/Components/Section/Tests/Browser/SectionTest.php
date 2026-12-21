<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Section\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TestCase;
use Bjnstnkvc\Mjml\Tests\Concerns\RegistersStandIns;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class SectionTest extends TestCase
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
                    <x-mj-section css-class="simple" background-color="#ff0000" padding="10px 20px 30px">
                        <x-mj-raw>
                            <div id="contents" style="font-size: 16px; line-height: 20px;">Hello John Doe</div>
                        </x-mj-raw>
                    </x-mj-section>
                    <x-mj-section css-class="wide" background-color="#00ff00" full-width="full-width">
                        <x-mj-raw>
                            <div id="within" style="height: 20px;"></div>
                        </x-mj-raw>
                    </x-mj-section>
                    <x-mj-section
                        css-class="image"
                        background-color="#0000ff"
                        background-position="right bottom"
                        background-repeat="no-repeat"
                        background-size="cover"
                        background-url="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7"
                        border-radius="10px"
                    />
                    <x-mj-section direction="rtl">
                        @foreach(['first', 'second'] as $id)
                            <x-mj-raw>
                                <div id="{{ $id }}" style="display: inline-block; width: 50px; height: 20px;"></div>
                            </x-mj-raw>
                        @endforeach
                    </x-mj-section>
                </x-mj-body>
            </x-mjml>
            BLADE;
    }

    #[Test]
    public function it_shows_its_contents(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/')->assertSeeIn('.simple #contents', 'Hello John Doe');
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_stays_within_the_email(int $width, int $left, int $size): void
    {
        $this->browse(function (Browser $browser) use ($width, $left, $size): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([$left, $size, 60], $this->box($browser, '.simple'));
            $this->assertSame([$left + 20, $size - 40, 20], $this->box($browser, '#contents'));
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_spans_the_whole_screen(int $width, int $left, int $size): void
    {
        $this->browse(function (Browser $browser) use ($width, $left, $size): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([0, $width, 60], $this->box($browser, '.wide'));
            $this->assertSame([$left, $size, 20], $this->box($browser, '#within'));
            $this->assertSame('rgb(0, 255, 0)', $this->style($browser, '.wide', 'backgroundColor'));
        });
    }

    #[Test]
    public function it_shows_a_background_image(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            $this->assertStringStartsWith('url("data:image/gif', $this->style($browser, '.image', 'backgroundImage'));
            $this->assertSame('rgb(0, 0, 255)', $this->style($browser, '.image', 'backgroundColor'));
            $this->assertSame('100% 100%', $this->style($browser, '.image', 'backgroundPosition'));
            $this->assertSame('no-repeat', $this->style($browser, '.image', 'backgroundRepeat'));
            $this->assertSame('cover', $this->style($browser, '.image', 'backgroundSize'));
            $this->assertSame('10px', $this->style($browser, '.image', 'borderRadius'));
        });
    }

    #[Test]
    public function it_reverses_the_order_of_its_components(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $this->assertGreaterThan($this->box($browser, '#second')[0], $this->box($browser, '#first')[0]);
        });
    }

    /**
     * Screens, with the left edge and width of a section.
     *
     * @return array<string, array{int, int, int}>
     */
    public static function screens(): array
    {
        return [
            'desktop' => [1024, 212, 600],
            'as wide as the email' => [600, 0, 600],
            'phone' => [375, 0, 375],
        ];
    }

    /**
     * Left edge, width and height of an element.
     *
     * @return array{int, int, int}
     */
    private function box(Browser $browser, string $selector): array
    {
        /** @var array{int, int, int} $box */
        $box = $browser->script(<<<JS
            const box = document.querySelector('{$selector}').getBoundingClientRect();

            return [box.left, box.width, box.height];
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
