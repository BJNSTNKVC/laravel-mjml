<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\LoyaltyReward\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class LoyaltyRewardTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'loyalty-reward';
    }

    /**
     * @param  array{int, int}  $logo
     * @param  array{int, int}  $medal
     */
    #[Test]
    #[DataProvider('pictures')]
    public function it_centers_the_logo_above_the_medal(int $width, array $logo, array $medal): void
    {
        $this->browse(function (Browser $browser) use ($width, $logo, $medal): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([$logo, $medal], $this->places($browser, 'img[alt="Acme"], img[alt="Medal"]'));
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_centers_the_code_in_a_dashed_box_on_one_line(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            /** @var array{string, string, int, int} $code */
            $code = $browser->script(<<<'JS'
                const text = document.querySelector('p');
                const box = text.parentElement.getBoundingClientRect();
                const range = document.createRange();

                range.selectNodeContents(text);

                const lines = [...range.getClientRects()].filter((line) => line.width > 0).length;
                const border = getComputedStyle(text.parentElement).borderTopStyle;

                return [text.textContent.trim(), border, lines, Math.round(box.left + box.width / 2)];
                JS)[0];

            $this->assertSame(['GOLDSTAR', 'dashed', 1, intdiv($width, 2)], $code);
        });
    }

    #[Test]
    #[DataProvider('networks')]
    public function it_shows_the_networks_in_a_row(int $width, int $left): void
    {
        $this->browse(function (Browser $browser) use ($width, $left): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([[$left, 0], [$left + 48, 0], [$left + 96, 0]], $this->places($browser, 'a img'));
        });
    }

    /**
     * Screens, with the places of the logo and the medal.
     *
     * @return array<string, array{int, array{int, int}, array{int, int}}>
     */
    public static function pictures(): array
    {
        return [
            'as wide as the email' => [600, [275, 0], [210, 90]],
            'phone' => [360, [155, 0], [90, 90]],
        ];
    }

    /**
     * Screens the code is on.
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
     * Screens, with the left edge of the first network.
     *
     * @return array<string, array{int, int}>
     */
    public static function networks(): array
    {
        return [
            'as wide as the email' => [600, 238],
            'phone' => [360, 118],
        ];
    }
}
