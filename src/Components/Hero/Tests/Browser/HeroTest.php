<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Hero\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class HeroTest extends TestCase
{
    #[Override]
    protected function mail(): string
    {
        return <<<'BLADE'
            <x-mjml lang="en">
                <x-mj-body>
                    @foreach(['top', 'middle', 'bottom'] as $align)
                        <x-mj-hero
                            :css-class="$align"
                            background-color="#ff0000"
                            background-height="300px"
                            background-url="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7"
                            background-width="600px"
                            height="300px"
                            inner-background-color="#00ff00"
                            padding="20px 30px"
                            :vertical-align="$align"
                        >
                            <x-mj-spacer height="60px" />
                            <x-mj-spacer css-class="last" height="40px" />
                        </x-mj-hero>
                    @endforeach
                    <x-mj-hero
                        css-class="fluid"
                        background-height="300px"
                        background-width="600px"
                        mode="fluid-height"
                        vertical-align="middle"
                    >
                        <x-mj-spacer height="40px" />
                    </x-mj-hero>
                    <x-mj-hero css-class="full" background-height="50px" background-width="600px" mode="fluid-height">
                        <x-mj-spacer height="400px" />
                    </x-mj-hero>
                </x-mj-body>
            </x-mjml>
            BLADE;
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_keeps_a_fixed_height(int $width, int $left, int $size): void
    {
        $this->browse(function (Browser $browser) use ($width, $left, $size): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([$left, 0, $size, 300], $this->box($browser, '.top'));
            $this->assertSame([$left, 300, $size, 300], $this->box($browser, '.middle'));
        });
    }

    #[Test]
    public function it_puts_its_contents_below_each_other(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $this->assertSame([30, 20, 540, 100], $this->box($browser, '.top .mj-hero-content'));
            $this->assertSame([30, 80, 540, 40], $this->box($browser, '.top .last'));
        });
    }

    #[Test]
    #[DataProvider('alignments')]
    public function it_aligns_its_contents(string $align, int $top): void
    {
        $this->browse(function (Browser $browser) use ($align, $top): void {
            $this->viewport($browser, 600)->visit('/');

            $this->assertSame([30, $top, 540, 100], $this->box($browser, ".{$align} .mj-hero-content"));
        });
    }

    #[Test]
    public function it_shows_an_image_behind_its_contents(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $this->assertStringStartsWith('url("data:image/gif', $this->style($browser, '.top td', 'backgroundImage'));
            $this->assertSame('cover', $this->style($browser, '.top td', 'backgroundSize'));
            $this->assertSame('rgb(255, 0, 0)', $this->style($browser, '.top td', 'backgroundColor'));
            $this->assertSame('rgb(0, 255, 0)', $this->style($browser, '.top .mj-hero-content', 'backgroundColor'));
        });
    }

    #[Test]
    #[DataProvider('fluid')]
    public function it_follows_the_height_of_its_image(int $width, int $size, int $height): void
    {
        $this->browse(function (Browser $browser) use ($width, $size, $height): void {
            $this->viewport($browser, $width)->visit('/');

            [, $top, $heroWidth, $heroHeight] = $this->box($browser, '.fluid');
            [, $contentTop, , $contentHeight] = $this->box($browser, '.fluid .mj-hero-content');

            $this->assertSame([$size, $height], [$heroWidth, $heroHeight]);
            $this->assertEqualsWithDelta(($height - 40) / 2, $contentTop - $top, 1);
            $this->assertSame(40, $contentHeight);
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_grows_with_its_contents(int $width, int $left, int $size): void
    {
        $this->browse(function (Browser $browser) use ($width, $left, $size): void {
            $this->viewport($browser, $width)->visit('/');

            [$heroLeft, , $heroWidth, $heroHeight] = $this->box($browser, '.full');

            $this->assertSame([$left, $size, 400], [$heroLeft, $heroWidth, $heroHeight]);
        });
    }

    /**
     * Screens, with the left edge and width of a hero.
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
     * Vertical alignments, and the top edge of the contents.
     *
     * @return array<string, array{string, int}>
     */
    public static function alignments(): array
    {
        return [
            'top' => ['top', 20],
            'middle' => ['middle', 400],
            'bottom' => ['bottom', 780],
        ];
    }

    /**
     * Screens, with the width and height of a hero.
     *
     * @return array<string, array{int, int, int}>
     */
    public static function fluid(): array
    {
        return [
            'desktop' => [1024, 600, 300],
            'as wide as the email' => [600, 600, 300],
            'phone' => [360, 360, 180],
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
