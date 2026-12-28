<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\Newsletter\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class NewsletterTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'newsletter';
    }

    /**
     * @param  array{int, int}  $picture
     * @param  array{int, int}  $text
     */
    #[Test]
    #[DataProvider('stories')]
    public function it_shows_each_picture_next_to_its_story_or_above_it(int $width, array $picture, array $text): void
    {
        $this->browse(function (Browser $browser) use ($width, $picture, $text): void {
            $this->viewport($browser, $width)->visit('/');

            foreach (['Lighthouse', 'Sailboat'] as $name) {
                $image = "img[alt=\"{$name}\"]";
                $story = ".mj-column-px-130:has({$image}) + .mj-column-px-350";

                $this->assertSame([$picture, $text], $this->places($browser, "{$image}, {$story}"));
            }
        });
    }

    #[Test]
    #[DataProvider('images')]
    public function it_fits_the_large_image_to_the_screen(int $screen, int $width, int $height): void
    {
        $this->browse(function (Browser $browser) use ($screen, $width, $height): void {
            $this->viewport($browser, $screen)->visit('/');

            /** @var list<int> $size */
            $size = $browser->script(<<<'JS'
                const box = document.querySelector('img[alt="Coast"]').getBoundingClientRect();

                return [Math.round(box.width), Math.round(box.height)];
                JS)[0];

            $this->assertSame([$width, $height], $size);
        });
    }

    #[Test]
    #[DataProvider('networks')]
    public function it_shows_the_networks_in_a_row(int $width, int $left): void
    {
        $this->browse(function (Browser $browser) use ($width, $left): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([[$left, 0], [$left + 28, 0]], $this->places($browser, 'a img'));
        });
    }

    /**
     * Screens, with the places of a picture and its story.
     *
     * @return array<string, array{int, array{int, int}, array{int, int}}>
     */
    public static function stories(): array
    {
        return [
            'as wide as the email' => [600, [75, 0], [190, -10]],
            'phone' => [360, [130, 0], [0, 110]],
        ];
    }

    /**
     * Screens, with the width and height of the large image.
     *
     * @return array<string, array{int, int, int}>
     */
    public static function images(): array
    {
        return [
            'as wide as the email' => [600, 550, 310],
            'phone' => [360, 310, 175],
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
            'as wide as the email' => [600, 276],
            'phone' => [360, 156],
        ];
    }
}
