<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Navbar\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TestCase;
use Illuminate\Support\Collection;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class NavbarTest extends TestCase
{
    #[Override]
    protected function mail(): string
    {
        return <<<'BLADE'
            <x-mjml lang="en">
                <x-mj-body>
                    <x-mj-section padding="0">
                        <x-mj-column>
                            <x-mj-navbar css-class="folded" hamburger="hamburger">
                                <x-mj-navbar-link css-class="home" href="https://example.com">Home</x-mj-navbar-link>
                                <x-mj-navbar-link href="https://example.com/shop">Shop</x-mj-navbar-link>
                                <x-mj-navbar-link href="https://example.com/contact">Contact</x-mj-navbar-link>
                            </x-mj-navbar>
                            <x-mj-navbar css-class="other" hamburger="hamburger" ico-align="right" ico-padding="0">
                                <x-mj-navbar-link href="https://example.com/account">Account</x-mj-navbar-link>
                            </x-mj-navbar>
                            <x-mj-navbar css-class="plain">
                                @foreach(range(1, 6) as $page)
                                    <x-mj-navbar-link href="https://example.com/{{ $page }}">Page {{ $page }}</x-mj-navbar-link>
                                @endforeach
                            </x-mj-navbar>
                            @foreach(['left', 'center', 'right'] as $align)
                                <x-mj-navbar :align="$align" :css-class="$align">
                                    <x-mj-navbar-link href="https://example.com" padding="10px">Home</x-mj-navbar-link>
                                </x-mj-navbar>
                            @endforeach
                        </x-mj-column>
                    </x-mj-section>
                </x-mj-body>
            </x-mjml>
            BLADE;
    }

    #[Test]
    #[DataProvider('wide')]
    public function it_shows_the_links_in_a_row_from_the_breakpoint(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([3], $this->rows($browser, '.folded'));
            $this->assertFalse($this->isShown($browser, '.folded label'));
            $this->assertFalse($this->isShown($browser, '.folded input'));
        });
    }

    #[Test]
    #[DataProvider('phones')]
    public function it_folds_the_links_on_phones(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([], $this->rows($browser, '.folded'));
            $this->assertTrue($this->isShown($browser, '.folded .mj-menu-icon-open'));
            $this->assertFalse($this->isShown($browser, '.folded .mj-menu-icon-close'));
        });
    }

    #[Test]
    public function it_opens_and_closes_the_links_with_the_icon(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 375)->visit('/')->click('.folded label');

            $this->assertSame([1, 1, 1], $this->rows($browser, '.folded'));
            $this->assertSame(375, $this->box($browser, '.folded .home')['width']);
            $this->assertFalse($this->isShown($browser, '.folded .mj-menu-icon-open'));
            $this->assertTrue($this->isShown($browser, '.folded .mj-menu-icon-close'));
            $this->assertSame([], $this->rows($browser, '.other'));

            $browser->click('.folded label');

            $this->assertSame([], $this->rows($browser, '.folded'));
            $this->assertTrue($this->isShown($browser, '.folded .mj-menu-icon-open'));
        });
    }

    #[Test]
    public function it_aligns_the_icon(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 375)->visit('/');

            $icon = $this->box($browser, '.folded .mj-menu-icon-open');
            $other = $this->box($browser, '.other .mj-menu-icon-open');

            $this->assertEqualsWithDelta(375 / 2, $icon['left'] + $icon['width'] / 2, 1);
            $this->assertEqualsWithDelta(375, $other['left'] + $other['width'], 1);
        });
    }

    #[Test]
    public function it_continues_on_the_next_row_without_an_icon(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');
            $this->assertSame([6], $this->rows($browser, '.plain'));

            $this->viewport($browser, 320)->visit('/');
            $this->assertGreaterThan(1, count($this->rows($browser, '.plain')));
            $this->assertSame(320, $browser->script('return document.documentElement.scrollWidth;')[0]);
        });
    }

    #[Test]
    #[DataProvider('widths')]
    public function it_aligns_the_links(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            $left = $this->box($browser, '.left a');
            $center = $this->box($browser, '.center a');
            $right = $this->box($browser, '.right a');

            $this->assertEqualsWithDelta(0, $left['left'], 1);
            $this->assertEqualsWithDelta($width / 2, $center['left'] + $center['width'] / 2, 1);
            $this->assertEqualsWithDelta($width, $right['left'] + $right['width'], 1);
            $this->assertSame(42, $left['height']);
        });
    }

    /**
     * Widths of the screen from the breakpoint.
     *
     * @return array<string, array{int}>
     */
    public static function wide(): array
    {
        return [
            'as wide as the email' => [600],
            'at the breakpoint' => [480],
        ];
    }

    /**
     * Widths of the screen below the breakpoint.
     *
     * @return array<string, array{int}>
     */
    public static function phones(): array
    {
        return [
            'below the breakpoint' => [479],
            'phone' => [375],
        ];
    }

    /**
     * Widths of the screen.
     *
     * @return array<string, array{int}>
     */
    public static function widths(): array
    {
        return [
            'as wide as the email' => [600],
            'phone' => [375],
        ];
    }

    /**
     * Number of links shown in each row of a navbar.
     *
     * @return array<int, int>
     */
    private function rows(Browser $browser, string $navbar): array
    {
        /** @var list<int> $tops */
        $tops = $browser->script(<<<JS
            return [...document.querySelectorAll('{$navbar} a')]
                .filter((link) => link.offsetParent !== null)
                .map((link) => Math.round(link.getBoundingClientRect().top));
            JS)[0];

        return Collection::make($tops)
            ->countBy()
            ->values()
            ->all();
    }

    /**
     * Whether an element takes up space on the screen.
     */
    private function isShown(Browser $browser, string $selector): bool
    {
        $box = $this->box($browser, $selector);

        return $box['width'] > 0 && $box['height'] > 0;
    }

    /**
     * Left edge and size of an element.
     *
     * @return array{left: float|int, width: float|int, height: float|int}
     */
    private function box(Browser $browser, string $selector): array
    {
        /** @var array{left: float|int, width: float|int, height: float|int} $box */
        $box = $browser->script(<<<JS
            const { left, width, height } = document.querySelector('{$selector}').getBoundingClientRect();

            return { left, width, height };
            JS)[0];

        return $box;
    }
}
