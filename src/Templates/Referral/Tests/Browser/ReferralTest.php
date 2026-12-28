<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\Referral\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ReferralTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'referral';
    }

    #[Test]
    #[DataProvider('images')]
    public function it_fills_the_top_of_the_email_with_the_image(int $screen, int $width, int $height): void
    {
        $this->browse(function (Browser $browser) use ($screen, $width, $height): void {
            $this->viewport($browser, $screen)->visit('/');

            /** @var list<int> $box */
            $box = $browser->script(<<<'JS'
                const box = document.querySelector('img[alt="Friends"]').getBoundingClientRect();

                return [box.left, box.top, box.width, box.height].map(Math.round);
                JS)[0];

            $this->assertSame([0, 0, $width, $height], $box);
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_centers_the_button_below_the_offer(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertTrue($browser->script(<<<'JS'
                const texts = [...document.querySelectorAll('td > div')];
                const offer = texts.findLast((text) => text.textContent.includes('JOHN20')).getBoundingClientRect();
                const button = document.querySelector('a').getBoundingClientRect();
                const center = (button.left + button.right) / 2;

                return Math.abs(center - window.innerWidth / 2) < 1 && button.top > offer.bottom;
                JS)[0]);
        });
    }

    /**
     * Screens, with the width and height of the image.
     *
     * @return array<string, array{int, int, int}>
     */
    public static function images(): array
    {
        return [
            'as wide as the email' => [600, 600, 300],
            'phone' => [360, 360, 180],
        ];
    }

    /**
     * Screens the button is on.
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
