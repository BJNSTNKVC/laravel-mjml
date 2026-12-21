<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Helpers;

use Bjnstnkvc\Mjml\Helpers\Breakpoint;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class BreakpointTest extends TestCase
{
    #[Test]
    #[DataProvider('breakpoints')]
    public function it_finds_the_widest_screen_below_a_breakpoint(string $breakpoint, string $expected): void
    {
        $this->assertSame($expected, Breakpoint::lower($breakpoint));
    }

    /**
     * Breakpoints with the width MJML puts below them.
     *
     * @return array<string, array{string, string}>
     */
    public static function breakpoints(): array
    {
        return [
            'pixels' => ['480px', '479px'],
            'no unit' => ['320', '319px'],
            'decimals' => ['480.5px', '479px'],
            'another unit' => ['30em', '29px'],
            'spaces in front' => [' 600px', '599px'],
            'no number' => ['auto', 'auto'],
            'nothing' => ['', ''],
        ];
    }
}
