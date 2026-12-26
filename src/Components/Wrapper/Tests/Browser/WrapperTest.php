<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Wrapper\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class WrapperTest extends TestCase
{
    #[Override]
    protected function mail(): string
    {
        return <<<'BLADE'
            <x-mjml lang="en">
                <x-mj-body>
                    <x-mj-wrapper css-class="card" background-color="#ff0000" border="5px solid #000000" gap="10px" padding="20px 15px">
                        @foreach(['first', 'second', 'third'] as $class)
                            <x-mj-section :css-class="$class" background-color="#ffffff" padding="0">
                                <x-mj-column>
                                    <x-mj-text padding="0" line-height="30px">Hello John Doe</x-mj-text>
                                </x-mj-column>
                            </x-mj-section>
                        @endforeach
                    </x-mj-wrapper>
                    <x-mj-wrapper css-class="joined" padding="0">
                        <x-mj-section css-class="above" padding="0">
                            <x-mj-column css-class="left"><x-mj-spacer height="20px" /></x-mj-column>
                            <x-mj-column css-class="right"><x-mj-spacer height="20px" /></x-mj-column>
                        </x-mj-section>
                        <x-mj-section css-class="below" padding="0">
                            <x-mj-column><x-mj-spacer height="20px" /></x-mj-column>
                        </x-mj-section>
                    </x-mj-wrapper>
                    <x-mj-wrapper css-class="wide" background-color="#00ff00" full-width="full-width" padding="0">
                        <x-mj-section css-class="within" full-width="full-width" padding="0">
                            <x-mj-column><x-mj-spacer height="20px" /></x-mj-column>
                        </x-mj-section>
                    </x-mj-wrapper>
                    <x-mj-wrapper
                        css-class="image"
                        background-repeat="no-repeat"
                        background-size="cover"
                        background-url="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7"
                    >
                        <x-mj-section />
                        <x-mj-section />
                    </x-mj-wrapper>
                </x-mj-body>
            </x-mjml>
            BLADE;
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_puts_one_background_and_border_around_its_sections(int $width, int $left, int $size): void
    {
        $this->browse(function (Browser $browser) use ($width, $left, $size): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([$left, 0, $size, 160], $this->box($browser, '.card'));
            $this->assertSame([$left + 20, 25, $size - 40, 30], $this->box($browser, '.first'));
            $this->assertSame('rgb(255, 0, 0)', $this->style($browser, '.card', 'backgroundColor'));
            $this->assertSame('5px', $this->style($browser, '.card td', 'borderTopWidth'));
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_leaves_a_gap_between_its_sections(int $width, int $left, int $size): void
    {
        $this->browse(function (Browser $browser) use ($width, $left, $size): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([$left + 20, 65, $size - 40, 30], $this->box($browser, '.second'));
            $this->assertSame([$left + 20, 105, $size - 40, 30], $this->box($browser, '.third'));
        });
    }

    #[Test]
    public function it_joins_its_sections_without_a_gap(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $this->assertSame([0, 160, 600, 20], $this->box($browser, '.above'));
            $this->assertSame([0, 180, 600, 20], $this->box($browser, '.below'));
        });
    }

    #[Test]
    public function it_stacks_the_columns_inside_on_phones(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $this->assertSame([0, 160, 300, 20], $this->box($browser, '.left'));
            $this->assertSame([300, 160, 300, 20], $this->box($browser, '.right'));

            $this->viewport($browser, 375)->visit('/');

            $this->assertSame([0, 160, 375, 20], $this->box($browser, '.left'));
            $this->assertSame([0, 180, 375, 20], $this->box($browser, '.right'));
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_spans_the_whole_screen(int $width, int $left, int $size): void
    {
        $this->browse(function (Browser $browser) use ($width, $left, $size): void {
            $this->viewport($browser, $width)->visit('/');

            [$wideLeft, , $wideSize] = $this->box($browser, '.wide');
            [$withinLeft, , $withinSize] = $this->box($browser, '.within');

            $this->assertSame([0, $width], [$wideLeft, $wideSize]);
            $this->assertSame([$left, $size], [$withinLeft, $withinSize]);
            $this->assertSame('rgb(0, 255, 0)', $this->style($browser, '.wide', 'backgroundColor'));
        });
    }

    #[Test]
    public function it_shows_one_background_image_behind_its_sections(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $this->assertStringStartsWith('url("data:image/gif', $this->style($browser, '.image', 'backgroundImage'));
            $this->assertSame('cover', $this->style($browser, '.image', 'backgroundSize'));
            $this->assertSame(120, $this->box($browser, '.image')[3]);
        });
    }

    /**
     * Screens, with the left edge and width of a wrapper.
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
     * Left edge, top edge, width and height of an element.
     *
     * @return array{int, int, int, int}
     */
    private function box(Browser $browser, string $selector): array
    {
        /** @var array{int, int, int, int} $box */
        $box = $browser->script(<<<JS
            const box = document.querySelector('{$selector}').getBoundingClientRect();

            return [box.left, box.top, box.width, box.height];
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
