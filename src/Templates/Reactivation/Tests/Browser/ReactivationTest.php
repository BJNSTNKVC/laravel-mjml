<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\Reactivation\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ReactivationTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'reactivation';
    }

    /**
     * @param  array{int, int}  $logo
     * @param  array{int, int}  $slogan
     */
    #[Test]
    #[DataProvider('headers')]
    public function it_shows_the_logo_next_to_the_slogan_or_above_it(int $width, array $logo, array $slogan): void
    {
        $this->browse(function (Browser $browser) use ($width, $logo, $slogan): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([$logo, $slogan], $this->places($browser, 'img[alt="Acme"], .mj-column-px-500'));
        });
    }

    #[Test]
    #[DataProvider('pictures')]
    public function it_centers_the_picture_above_the_message(int $width, int $left): void
    {
        $this->browse(function (Browser $browser) use ($width, $left): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([[$left, 0]], $this->places($browser, 'img[alt="Suitcase"]'));
        });
    }

    /**
     * @param  list<array{int, int}>  $expected
     */
    #[Test]
    #[DataProvider('offers')]
    public function it_shows_the_offers_in_a_row_or_a_list(int $width, array $expected): void
    {
        $this->browse(function (Browser $browser) use ($width, $expected): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame($expected, $this->places($browser, '.mj-column-per-33-333333333333336 img'));
        });
    }

    /**
     * Screens, with the places of the logo and the slogan.
     *
     * @return array<string, array{int, array{int, int}, array{int, int}}>
     */
    public static function headers(): array
    {
        return [
            'as wide as the email' => [600, [25, 0], [100, 0]],
            'phone' => [360, [25, 0], [0, 60]],
        ];
    }

    /**
     * Screens, with the left edge of the picture.
     *
     * @return array<string, array{int, int}>
     */
    public static function pictures(): array
    {
        return [
            'as wide as the email' => [600, 205],
            'phone' => [360, 85],
        ];
    }

    /**
     * Screens, with the places of the pictures of the offers.
     *
     * @return array<string, array{int, list<array{int, int}>}>
     */
    public static function offers(): array
    {
        return [
            'as wide as the email' => [600, [[25, 0], [225, 0], [425, 0]]],
            'phone' => [360, [[105, 0], [105, 251], [105, 502]]],
        ];
    }
}
