<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\Christmas\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ChristmasTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'christmas';
    }

    #[Test]
    #[DataProvider('images')]
    public function it_fits_the_large_images_to_the_screen(int $screen, int $tree, int $stockings): void
    {
        $this->browse(function (Browser $browser) use ($screen, $tree, $stockings): void {
            $this->viewport($browser, $screen)->visit('/');

            $this->assertSame([0, $screen, $tree], $this->box($browser, 'Christmas tree'));
            $this->assertSame([0, $screen, $stockings], $this->box($browser, 'Stockings'));
        });
    }

    /**
     * @param  array{int, int}  $picture
     * @param  array{int, int}  $text
     */
    #[Test]
    #[DataProvider('stories')]
    public function it_shows_each_picture_next_to_its_story_or_above_it(int $width, string $name, array $picture, array $text): void
    {
        $this->browse(function (Browser $browser) use ($width, $name, $picture, $text): void {
            $this->viewport($browser, $width)->visit('/');

            $image = "img[alt=\"{$name}\"]";
            $story = ".mj-column-per-50:has({$image}) + .mj-column-per-50";

            $this->assertSame([$picture, $text], $this->places($browser, "{$image}, {$story}"));
        });
    }

    #[Test]
    #[DataProvider('networks')]
    public function it_shows_the_networks_in_a_row(int $width, int $left): void
    {
        $this->browse(function (Browser $browser) use ($width, $left): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([[$left, 0], [$left + 28, 0], [$left + 56, 0]], $this->places($browser, 'a img'));
        });
    }

    /**
     * Screens, with the heights of the large images.
     *
     * @return array<string, array{int, int, int}>
     */
    public static function images(): array
    {
        return [
            'as wide as the email' => [600, 430, 260],
            'phone' => [360, 258, 156],
        ];
    }

    /**
     * Screens and pictures, with the places of a picture and its story.
     *
     * @return array<string, array{int, string, array{int, int}, array{int, int}}>
     */
    public static function stories(): array
    {
        return [
            'first, as wide as the email' => [600, 'Gingerbread man', [30, 0], [300, 0]],
            'second, as wide as the email' => [600, 'Ornament', [330, 0], [0, 0]],
            'third, as wide as the email' => [600, 'Snowman', [30, 0], [300, 0]],
            'first, phone' => [360, 'Gingerbread man', [60, 0], [0, 320]],
            'second, phone' => [360, 'Ornament', [60, 0], [0, 320]],
            'third, phone' => [360, 'Snowman', [60, 0], [0, 320]],
        ];
    }

    /**
     * Screens, with the left edge of the first network.
     *
     * @return array<string, array{int, int}>
     */
    public static function networks(): array
    {
        return [
            'as wide as the email' => [600, 262],
            'phone' => [360, 142],
        ];
    }

    /**
     * Left edge, width and height of an image.
     *
     * @return list<int>
     */
    private function box(Browser $browser, string $name): array
    {
        /** @var list<int> $box */
        $box = $browser->script(<<<JS
            const box = document.querySelector('img[alt="{$name}"]').getBoundingClientRect();

            return [box.left, box.width, box.height].map(Math.round);
            JS)[0];

        return $box;
    }
}
