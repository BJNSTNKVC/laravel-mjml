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
            <x-mjml lang="en">
                <x-mj-head>
                    <x-mj-title>Welcome, John Doe</x-mj-title>
                    <x-mj-preview>Dolor sit amet</x-mj-preview>
                </x-mj-head>
                <x-mj-body>
                    <x-mj-section padding="0">
                        @foreach(['one' => 'Hello John Doe', 'two' => 'Lorem ipsum'] as $id => $text)
                            <x-mj-column>
                                <x-mj-raw>
                                    <div id="{{ $id }}" style="font-size: 13px;">{{ $text }}</div>
                                </x-mj-raw>
                            </x-mj-column>
                        @endforeach
                    </x-mj-section>
                </x-mj-body>
            </x-mjml>
            BLADE;
    }

    #[Test]
    public function it_shows_the_email_in_a_browser(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/')
                ->assertTitle('Welcome, John Doe')
                ->assertSeeIn('#one', 'Hello John Doe')
                ->assertSeeIn('#two', 'Lorem ipsum')
                ->assertSourceHas('Dolor sit amet')
                ->assertDontSee('Dolor sit amet');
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
