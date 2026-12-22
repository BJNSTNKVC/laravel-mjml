<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Helpers;

use Bjnstnkvc\Mjml\Enums\Side;
use Bjnstnkvc\Mjml\Helpers\Shorthand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ShorthandTest extends TestCase
{
    /**
     * @param  list<int>  $sides
     */
    #[Test]
    #[DataProvider('paddings')]
    public function it_reads_each_side(string $value, array $sides): void
    {
        $this->assertSame($sides, [
            Shorthand::side($value, Side::Top),
            Shorthand::side($value, Side::Right),
            Shorthand::side($value, Side::Bottom),
            Shorthand::side($value, Side::Left),
        ]);
    }

    #[Test]
    #[DataProvider('borders')]
    public function it_reads_the_width_of_a_border(string $value, int $width): void
    {
        $this->assertSame($width, Shorthand::border($value));
    }

    /**
     * Paddings with the top, right, bottom and left MJML reads.
     *
     * @return array<string, array{string, list<int>}>
     */
    public static function paddings(): array
    {
        return [
            'one value' => ['10px', [10, 10, 10, 10]],
            'two values' => ['10px 20px', [10, 20, 10, 20]],
            'three values' => ['10px 20px 30px', [10, 20, 30, 20]],
            'four values' => ['1px 2px 3px 4px', [1, 2, 3, 4]],
            'more than four values' => ['1px 2px 3px 4px 5px', [1, 2, 3, 4]],
            'extra whitespace' => [" 10px\n 20px ", [10, 20, 10, 20]],
            'decimals' => ['10.9px 3.7px', [10, 3, 10, 3]],
            'percentages' => ['5%', [5, 5, 5, 5]],
            'nothing' => ['', [0, 0, 0, 0]],
        ];
    }

    /**
     * Borders with the width MJML reads.
     *
     * @return array<string, array{string, int}>
     */
    public static function borders(): array
    {
        return [
            'width first' => ['1px solid #000000', 1],
            'width later' => ['solid 2px red', 2],
            'decimals' => ['2.5px dashed red', 2],
            'digits in the color' => ['solid #123456', 0],
            'none' => ['none', 0],
            'nothing' => ['', 0],
        ];
    }
}
