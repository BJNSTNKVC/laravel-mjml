<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\TechBlog\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Illuminate\Support\Arr;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class TechBlogTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'tech-blog';
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_covers_the_header_with_its_picture(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            /** @var array{int, string, string, string} $header */
            $header = $browser->script(<<<'JS'
                const header = document.querySelector('[background]').closest('[style*="border-radius"]');
                const style = getComputedStyle(header);
                const width = Math.round(header.getBoundingClientRect().width);

                return [width, style.backgroundSize, style.borderTopLeftRadius, style.borderTopRightRadius];
                JS)[0];

            $this->assertSame([$width, 'cover', '20px', '20px'], $header);
        });
    }

    /**
     * @param  list<array{int, int}>  $sizes
     */
    #[Test]
    #[DataProvider('pictures')]
    public function it_fits_each_picture_in_its_column(int $screen, array $sizes): void
    {
        $this->browse(function (Browser $browser) use ($screen, $sizes): void {
            $this->viewport($browser, $screen)->visit('/');

            $this->assertSame($sizes, $browser->script(<<<'JS'
                const boxes = [...document.querySelectorAll('a > img')].map((picture) => picture.getBoundingClientRect());

                return boxes.map((box) => [Math.round(box.width), Math.round(box.height)]);
                JS)[0]);
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_shows_the_topic_right_below_each_picture(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            /** @var list<array{int, int, string}> $topics */
            $topics = $browser->script(<<<'JS'
                const pictures = [...document.querySelectorAll('a > img')];
                const topics = [...document.querySelectorAll('.label')];

                return pictures.map((picture, index) => {
                    const [first, second] = [picture, topics[index]].map((part) => part.getBoundingClientRect());
                    const corner = getComputedStyle(topics[index]).borderBottomLeftRadius;

                    return [Math.round(second.top - first.bottom), Math.round(second.width - first.width), corner];
                });
                JS)[0];

            $this->assertSame([[0, 0, '10px'], [0, 0, '10px'], [0, 0, '10px']], $topics);
        });
    }

    #[Test]
    public function it_shows_two_articles_side_by_side(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $pictures = $this->places($browser, 'img[src*="drone"], img[src*="robot"]');
            $buttons = $this->places($browser, 'td[align="left"] a[style*="inline-block"]');

            $this->assertSame([[32, 0], [311, 0]], $pictures);
            $this->assertSame([32, 32, 311], Arr::pluck($buttons, 0));
            $this->assertSame($buttons[1][1], $buttons[2][1]);
        });
    }

    #[Test]
    public function it_stacks_the_two_articles_on_phones(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 360)->visit('/');

            /** @var array{int, int, bool} $articles */
            $articles = $browser->script(<<<'JS'
                const [, first, second] = [...document.querySelectorAll('a > img')].map((picture) => {
                    return picture.closest('.mj-outlook-group-fix').getBoundingClientRect();
                });

                return [Math.round(first.left), Math.round(second.left), first.bottom <= second.top];
                JS)[0];

            $this->assertSame([32, 32, true], $articles);
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_draws_a_line_above_each_quick_read(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            /** @var list<int> $spaces */
            $spaces = $browser->script(<<<'JS'
                const titles = [...document.querySelectorAll('.story')];

                return titles.map((title) => {
                    const line = title.closest('tr').previousElementSibling.querySelector('p');

                    return Math.round(title.firstElementChild.getBoundingClientRect().top - line.getBoundingClientRect().bottom);
                });
                JS)[0];

            $this->assertSame([26, 26, 26], $spaces);
        });
    }

    /**
     * Widths of screens.
     *
     * @return array<string, array{int}>
     */
    public static function screens(): array
    {
        return [
            'as wide as the email' => [600],
            'phone' => [360],
        ];
    }

    /**
     * Screens, with the width and height of each picture.
     *
     * @return array<string, array{int, list<array{int, int}>}>
     */
    public static function pictures(): array
    {
        return [
            'as wide as the email' => [600, [[536, 230], [257, 177], [257, 177]]],
            'phone' => [360, [[296, 127], [296, 204], [296, 204]]],
        ];
    }
}
