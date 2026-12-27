<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Breakpoint\Tests\Unit;

use Bjnstnkvc\Mjml\Components\Breakpoint\View\Components\Breakpoint;
use Bjnstnkvc\Mjml\Tests\TestCase;
use Illuminate\Support\Str;
use Illuminate\View\ComponentSlot;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class BreakpointTest extends TestCase
{
    #[Test]
    public function it_has_no_width_by_default(): void
    {
        $this->assertNull(Breakpoint::resolve([])->width);
    }

    #[Test]
    public function it_accepts_a_width(): void
    {
        $this->assertSame('320px', Breakpoint::resolve(['width' => '320px'])->width);
    }

    #[Test]
    #[DataProvider('widths')]
    public function it_reads_its_width_in_pixels(string|int|null $width, ?string $expected): void
    {
        $this->assertSame($expected, Breakpoint::resolve(['width' => $width])->screen());
    }

    #[Test]
    public function it_renders_nothing_where_it_is_written(): void
    {
        $breakpoint = Breakpoint::resolve(['width' => '320px']);
        $breakpoint->resolveView()(['slot' => new ComponentSlot('Lorem ipsum')]);

        $this->assertSame('', Str::trim($breakpoint->toHtml()));
    }

    /**
     * Widths as written and as printed in a media query.
     *
     * @return array<string, array{string|int|null, string|null}>
     */
    public static function widths(): array
    {
        return [
            'none' => [null, null],
            'empty' => ['', null],
            'only spaces' => ['  ', null],
            'pixels' => ['320px', '320px'],
            'decimals' => ['600.5px', '600.5px'],
            'zero' => ['0', '0px'],
            'spaces around it' => [" 320px\n", '320px'],
            'uppercase unit' => ['320PX', '320px'],
            'no unit' => ['320', '320px'],
            'number' => [320, '320px'],
            'percent' => ['50%', null],
            'another unit' => ['30em', null],
            'negative' => ['-320px', null],
            'no number' => ['wide', null],
            'end of the media query' => ['320px) { } * { display: none; }', null],
            'end of the style tag' => ['</style><script>', null],
        ];
    }
}
