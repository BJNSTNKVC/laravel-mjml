<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Body\Tests\Browser;

use Bjnstnkvc\Mjml\Tests\Browser\TestCase;
use Bjnstnkvc\Mjml\Tests\Concerns\RegistersStandIns;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class BodyTest extends TestCase
{
    use RegistersStandIns;

    /**
     * Serve the email with the stand-ins it contains.
     */
    #[Override]
    protected function defineWebRoutes($router): void
    {
        $this->setUpRegistersStandIns();

        parent::defineWebRoutes($router);
    }

    #[Override]
    protected function mail(): string
    {
        return <<<'BLADE'
            <x-mjml lang="en" dir="rtl">
                <x-mj-body background-color="#f4f4f4">
                    <x-mj-raw>
                        <div id="contents">Hello John Doe</div>
                    </x-mj-raw>
                </x-mj-body>
            </x-mjml>
            BLADE;
    }

    #[Test]
    public function it_shows_its_contents(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/')->assertSeeIn('#contents', 'Hello John Doe');
        });
    }

    #[Test]
    public function it_sets_the_reading_direction(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/');

            $this->assertSame(
                'rtl',
                $browser->script("return getComputedStyle(document.getElementById('contents')).direction;")[0],
            );
        });
    }

    #[Test]
    #[DataProvider('screens')]
    public function it_fills_the_screen_with_its_color(int $width): void
    {
        $this->browse(function (Browser $browser) use ($width): void {
            $this->viewport($browser, $width)->visit('/');

            $expected = [0, $width, 'rgb(244, 244, 244)'];

            $this->assertSame([$expected, $expected], $browser->script(<<<'JS'
                return [document.body, document.body.firstElementChild].map((element) => {
                    const box = element.getBoundingClientRect();

                    return [box.left, box.width, getComputedStyle(element).backgroundColor];
                });
                JS)[0]);
        });
    }

    /**
     * Widths of the screens an email is read on.
     *
     * @return array<string, array{int}>
     */
    public static function screens(): array
    {
        return [
            'desktop' => [1024],
            'as wide as the email' => [600],
            'phone' => [375],
        ];
    }
}
