<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\TicketPresale\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class TicketPresaleTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'ticket-presale';
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_keeps_the_top_line_side_by_side(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            $columns = '.mj-outlook-group-fix .mj-outlook-group-fix';

            $this->assertSame([[0, 0], [intdiv($width, 2), 0]], $this->places($browser, $columns));
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_shows_the_button_and_the_password_on_the_picture(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            /** @var array{int, bool, bool} $picture */
            $picture = $browser->script(<<<'JS'
                const box = (element) => element.getBoundingClientRect();
                const texts = [...document.querySelectorAll('a, strong')];

                const picture = box(document.querySelector('td[background], table[background]'));
                const button = box(texts.find((element) => element.textContent.trim() === 'Reserve your spot'));
                const password = box(texts.find((element) => element.textContent.trim() === 'FERRIS'));

                return [picture.width, picture.top < button.top, button.bottom < password.top && password.bottom < picture.bottom];
                JS)[0];

            $this->assertSame([$width, true, true], $picture);
        });
    }

    /**
     * @param  array{int, int}  $shirt
     * @param  array{int, int}  $campsite
     */
    #[Test]
    #[DataProvider('extras')]
    public function it_shows_the_extras_in_a_row_or_a_list(int $width, array $shirt, array $campsite): void
    {
        $this->browse(function (Browser $browser) use ($width, $shirt, $campsite): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([$shirt, $campsite], $this->places($browser, 'img[alt="T-shirt"], img[alt="Campsite"]'));
        });
    }

    /**
     * @param  list<array{int, int}>  $expected
     */
    #[Test]
    #[DataProvider('sponsors')]
    public function it_shows_the_sponsors_in_a_row_or_a_list(int $width, array $expected): void
    {
        $this->browse(function (Browser $browser) use ($width, $expected): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame($expected, $this->places($browser, 'img[alt="Sponsor"]'));
        });
    }

    /**
     * Screens, by their width.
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
     * Screens, with the places of the T-shirt and the campsite.
     *
     * @return array<string, array{int, array{int, int}, array{int, int}}>
     */
    public static function extras(): array
    {
        return [
            'as wide as the email' => [600, [5, 0], [310, 0]],
            'phone' => [360, [110, 0], [40, 259]],
        ];
    }

    /**
     * Screens, with the places of the sponsors.
     *
     * @return array<string, array{int, list<array{int, int}>}>
     */
    public static function sponsors(): array
    {
        return [
            'as wide as the email' => [600, [[28, 0], [178, 0], [328, 0], [478, 0]]],
            'phone' => [360, [[133, 0], [133, 70], [133, 140], [133, 210]]],
        ];
    }
}
