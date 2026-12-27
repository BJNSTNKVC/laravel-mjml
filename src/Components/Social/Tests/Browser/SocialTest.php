<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Social\Tests\Browser;

use Bjnstnkvc\Mjml\Components\Social\Enums\Network;
use Bjnstnkvc\Mjml\Tests\Browser\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class SocialTest extends TestCase
{
    #[Override]
    protected function mail(): string
    {
        return <<<'BLADE'
            <x-mjml lang="en">
                <x-mj-body>
                    <x-mj-section padding="0">
                        <x-mj-column>
                            <x-mj-social css-class="row" icon-size="40px" inner-padding="5px" padding="0">
                                @foreach(\Bjnstnkvc\Mjml\Components\Social\Enums\Network::cases() as $network)
                                    <x-mj-social-element :name="$network->value" />
                                @endforeach
                            </x-mj-social>
                            <x-mj-social css-class="list" align="left" icon-size="30px" inner-padding="5px" mode="vertical" padding="0">
                                <x-mj-social-element css-class="first" href="https://example.com" name="facebook">John Doe</x-mj-social-element>
                                <x-mj-social-element css-class="second" icon-height="60px" name="web">Jane Doe</x-mj-social-element>
                                <x-mj-social-element css-class="third" name="x">Freddie</x-mj-social-element>
                            </x-mj-social>
                            <x-mj-social icon-size="30px" padding="0">
                                <x-mj-social-element css-class="reversed" icon-position="right" name="x">Freddie</x-mj-social-element>
                            </x-mj-social>
                            @foreach(['left', 'center', 'right'] as $align)
                                <x-mj-social :align="$align" :css-class="$align" icon-size="40px" inner-padding="0" padding="0">
                                    <x-mj-social-element name="x" />
                                </x-mj-social>
                            @endforeach
                        </x-mj-column>
                    </x-mj-section>
                </x-mj-body>
            </x-mjml>
            BLADE;
    }

    #[Test]
    public function it_shows_the_icon_of_every_network(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            /** @var list<int> $widths */
            $widths = $browser->script("return [...document.querySelectorAll('.row img')].map((icon) => icon.naturalWidth);")[0];

            $this->assertSame(array_fill(0, count(Network::cases()), 192), $widths);
        });
    }

    /**
     * @param  list<int>  $rows
     */
    #[Test]
    #[DataProvider('screens')]
    public function it_continues_on_the_next_row_when_the_screen_is_full(int $width, array $rows): void
    {
        $this->browse(function (Browser $browser) use ($width, $rows): void {
            $this->viewport($browser, $width)->visit('/');

            /** @var list<int> $tops */
            $tops = $browser->script("return [...document.querySelectorAll('.row img')].map((icon) => icon.getBoundingClientRect().top);")[0];

            $this->assertSame($rows, Collection::make($tops)->countBy()->values()->all());
            $this->assertSame($width, $browser->script('return document.documentElement.scrollWidth;')[0]);
        });
    }

    #[Test]
    #[DataProvider('widths')]
    public function it_puts_the_networks_of_a_list_below_each_other(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            [$left, $top] = $this->box($browser, '.list .first');

            $this->assertSame([5, 5, 30, 30], $this->distance($this->box($browser, '.first img'), $left, $top));
            $this->assertSame([0, 40], Arr::take($this->distance($this->box($browser, '.second'), $left, $top), 2));
            $this->assertSame([5, 60, 30, 30], $this->distance($this->box($browser, '.second img'), $left, $top));
            $this->assertSame([0, 110], Arr::take($this->distance($this->box($browser, '.third'), $left, $top), 2));
        });
    }

    #[Test]
    public function it_puts_the_text_next_to_the_icon(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            [$icon] = $this->box($browser, '.first img');
            [$text] = $this->box($browser, '.first td + td > a');

            $this->assertSame($icon + 30 + 5, $text);

            [$icon] = $this->box($browser, '.reversed img');
            [$text] = $this->box($browser, '.reversed td > span');

            $this->assertLessThan($icon, $text);
        });
    }

    #[Test]
    #[DataProvider('alignments')]
    public function it_aligns_the_networks(string $align, int $left): void
    {
        $this->browse(function (Browser $browser) use ($align, $left): void {
            $this->viewport($browser, 600)->visit('/');

            [$icon, , $width, $height] = $this->box($browser, ".{$align} img");

            $this->assertSame([$left, 40, 40], [$icon, $width, $height]);
        });
    }

    #[Test]
    public function it_colors_the_icon(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            /** @var string $color */
            $color = $browser->script("return getComputedStyle(document.querySelector('.first table')).backgroundColor;")[0];

            $this->assertSame('rgb(59, 89, 152)', $color);
        });
    }

    /**
     * Screens, with the number of icons in each row.
     *
     * @return array<string, array{int, list<int>}>
     */
    public static function screens(): array
    {
        return [
            'as wide as the email' => [600, [12, 5]],
            'phone' => [375, [7, 7, 3]],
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
     * Alignments, and the left edge of an icon.
     *
     * @return array<string, array{string, int}>
     */
    public static function alignments(): array
    {
        return [
            'left' => ['left', 0],
            'center' => ['center', 280],
            'right' => ['right', 560],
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
     * Box measured from another point.
     *
     * @param  array{int, int, int, int}  $box
     * @return array{int, int, int, int}
     */
    private function distance(array $box, int $left, int $top): array
    {
        return [$box[0] - $left, $box[1] - $top, $box[2], $box[3]];
    }
}
