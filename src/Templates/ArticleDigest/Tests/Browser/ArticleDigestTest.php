<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\ArticleDigest\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ArticleDigestTest extends TemplateTestCase
{
    /**
     * Selector of the pictures of the smaller articles.
     */
    private const string ARTICLES = 'img[src*="knitting"], img[src*="embroidery"], img[src*="carving"]';

    #[Override]
    protected function template(): string
    {
        return 'article-digest';
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_keeps_the_size_of_each_picture(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            /** @var list<array{int, int}> $sizes */
            $sizes = $browser->script(<<<'JS'
                const boxes = [...document.querySelectorAll('a > img')].map((picture) => picture.getBoundingClientRect());

                return boxes.map((box) => [Math.round(box.width), Math.round(box.height)]);
                JS)[0];

            $this->assertSame([[128, 25], [250, 320], [168, 200], [168, 200], [168, 200]], $sizes);
        });
    }

    #[Test]
    public function it_shows_the_lead_article_next_to_its_picture(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            [$picture, $button] = $this->places($browser, 'img[src*="pottery"], td[align="left"] a[style*="inline-block"]');

            $this->assertSame([25, 0], $picture);
            $this->assertSame(325, $button[0]);
            $this->assertLessThan(320, $button[1]);
        });
    }

    #[Test]
    public function it_shows_the_lead_article_below_its_picture_on_phones(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 360)->visit('/');

            [$picture, $button] = $this->places($browser, 'img[src*="pottery"], td[align="left"] a[style*="inline-block"]');

            $this->assertSame([55, 0], $picture);
            $this->assertSame(25, $button[0]);
            $this->assertGreaterThan(320, $button[1]);
        });
    }

    #[Test]
    public function it_shows_three_articles_side_by_side(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 600)->visit('/');

            $pictures = $this->places($browser, self::ARTICLES);
            $buttons = Collection::make($this->places($browser, 'a[style*="padding:8px 14px"]'));

            $this->assertSame([[16, 0], [216, 0], [416, 0]], $pictures);
            $this->assertCount(3, $buttons);
            $this->assertSame([0], $buttons->pluck(1)->unique()->all());
        });
    }

    #[Test]
    public function it_stacks_the_three_articles_on_phones(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->viewport($browser, 360)->visit('/');

            [$first, $second, $third] = $this->places($browser, self::ARTICLES);

            $this->assertSame([96, 96, 96], Arr::pluck([$first, $second, $third], 0));
            $this->assertGreaterThan(200, $second[1]);
            $this->assertGreaterThan($second[1] + 200, $third[1]);
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_links_every_picture_and_button(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            /** @var list<string> $links */
            $links = $browser->script(<<<'JS'
                const links = [...document.querySelectorAll('a[href="https://example.com"]')];

                return links.map((link) => link.querySelector('img')?.alt ?? link.textContent.trim());
                JS)[0];

            $this->assertSame([
                'Acme',
                "Clay pot on a potter's wheel, below a shelf with vases",
                'Meet the potter',
                'Ball of wool with two knitting needles',
                'Find your wool',
                'Embroidery hoop with three flowers',
                'Try a stitch',
                'Wooden spoon and a carving knife',
                'Pick a branch',
                'Read it online',
                'unsubscribe',
            ], $links);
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
}
