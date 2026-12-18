<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Browser\Integration;

use Bjnstnkvc\Mjml\Tests\Browser\TestCase;
use Laravel\Dusk\Browser;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class RenderedMailTest extends TestCase
{
    #[Override]
    protected function mail(): string
    {
        return <<<'BLADE'
            <!doctype html>
            <html lang="en">
                <head>
                    <title>Welcome</title>
                    <meta name="viewport" content="width=device-width, initial-scale=1">
                    <style>
                        body { margin: 0; }
                        .section { margin: 0 auto; max-width: 600px; font-size: 0; }
                        .column { display: inline-block; width: 100%; font-size: 13px; vertical-align: top; }

                        @@media only screen and (min-width: 480px) {
                            .column { width: 50%; }
                        }
                    </style>
                </head>
                <body>
                    <div class="section">
                        @foreach(['one' => 'Hello John Doe', 'two' => 'Lorem ipsum'] as $id => $text)
                            <div id="{{ $id }}" class="column">{{ $text }}</div>
                        @endforeach
                    </div>
                </body>
            </html>
            BLADE;
    }

    #[Test]
    public function it_shows_the_email_in_a_browser(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/')
                ->assertTitle('Welcome')
                ->assertSeeIn('#one', 'Hello John Doe')
                ->assertSeeIn('#two', 'Lorem ipsum');
        });
    }

    /**
     * @param  array{one: array{int, int}, two: array{int, int}}  $expected
     */
    #[Test]
    #[DataProvider('screens')]
    public function it_lays_out_columns_for_the_screen(int $width, array $expected): void
    {
        $this->browse(function (Browser $browser) use ($width, $expected): void {
            $this->viewport($browser, $width)->visit('/');

            $this->assertSame($expected, $browser->script(<<<'JS'
                const boxes = ['one', 'two'].map((id) => [id, document.getElementById(id).getBoundingClientRect()]);

                return Object.fromEntries(boxes.map(([id, box]) => [id, [box.left, box.width]]));
                JS)[0]);
        });
    }

    /**
     * Left edge and width of each column per screen.
     *
     * @return array<string, array{int, array{one: array{int, int}, two: array{int, int}}}>
     */
    public static function screens(): array
    {
        return [
            'side by side on desktop' => [600, ['one' => [0, 300], 'two' => [300, 300]]],
            'stacked on a phone' => [375, ['one' => [0, 375], 'two' => [0, 375]]],
        ];
    }
}
