<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Templates\AppointmentAlert\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TemplateTestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class AppointmentAlertTest extends TemplateTestCase
{
    #[Override]
    protected function template(): string
    {
        return 'appointment-alert';
    }

    #[Test]
    #[DataProvider('calendars')]
    public function it_shows_the_calendar_right_above_the_appointment(int $screen, int $width, int $height): void
    {
        $this->browse(function (Browser $browser) use ($screen, $width, $height): void {
            $this->viewport($browser, $screen)->visit('/');

            /** @var list<int> $size */
            $size = $browser->script(<<<'JS'
                const calendar = document.querySelector('img[alt="Calendar"]').getBoundingClientRect();
                const appointment = document.querySelector('table[style*="#f3f6fa"]').getBoundingClientRect();

                return [calendar.width, calendar.height, appointment.top - calendar.bottom].map(Math.round);
                JS)[0];

            $this->assertSame([$width, $height, 0], $size);
        });
    }

    /**
     * @param  array{int, int}  $reschedule
     * @param  array{int, int}  $cancel
     */
    #[Test]
    #[DataProvider('buttons')]
    public function it_shows_the_buttons_next_to_or_below_each_other(int $width, array $reschedule, array $cancel): void
    {
        $this->browse(function (Browser $browser) use ($width, $reschedule, $cancel): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame([$reschedule, $cancel], $this->places($browser, 'td[role="presentation"]:has(> a)'));
        });
    }

    #[Test]
    public function it_rounds_the_corners_of_the_note(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            $this->assertSame('14px', $browser->script("return getComputedStyle(document.querySelector('.note')).borderRadius;")[0]);
        });
    }

    /**
     * Screens, with the width and height of the calendar.
     *
     * @return array<string, array{int, int, int}>
     */
    public static function calendars(): array
    {
        return [
            'as wide as the email' => [600, 600, 160],
            'phone' => [360, 360, 96],
        ];
    }

    /**
     * Screens, with the places of both buttons.
     *
     * @return array<string, array{int, array{int, int}, array{int, int}}>
     */
    public static function buttons(): array
    {
        return [
            'as wide as the email' => [600, [40, 0], [310, 0]],
            'phone' => [360, [40, 0], [40, 62]],
        ];
    }
}
