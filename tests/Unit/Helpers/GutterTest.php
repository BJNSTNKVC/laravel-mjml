<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Unit\Helpers;

use Bjnstnkvc\Mjml\Enums\Direction;
use Bjnstnkvc\Mjml\Enums\Unit;
use Bjnstnkvc\Mjml\Helpers\Gutter;
use Bjnstnkvc\Mjml\Helpers\Size;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class GutterTest extends TestCase
{
    /**
     * @param  list<string>  $widths
     */
    #[Test]
    #[DataProvider('widths')]
    public function it_takes_the_gutters_off_each_column(Size $gutter, Size $column, array $widths): void
    {
        foreach ($widths as $index => $width) {
            $narrowed = $this->gutter($gutter, $index, count($widths))->narrow($column);

            $this->assertSame($width, $narrowed->toString());
        }
    }

    #[Test]
    #[DataProvider('paddings')]
    public function it_pads_a_column(Size $gutter, Unit $unit, int $index, int $total, string $leftToRight, string $rightToLeft): void
    {
        $this->assertSame($leftToRight, $this->gutter($gutter, $index, $total)->padding($unit)->toString());
        $this->assertSame($rightToLeft, $this->gutter($gutter, $index, $total, Direction::RightToLeft)->padding($unit)->toString());
    }

    #[Test]
    #[DataProvider('stacks')]
    public function it_pads_a_stacked_column(int $index, int $total, string $padding): void
    {
        $gutter = $this->gutter(Size::pixels(30), $index, $total);

        $this->assertSame($padding, $gutter->stacked()->toString());
    }

    #[Test]
    #[DataProvider('classes')]
    public function it_names_the_class(Size $gutter, Unit $unit, Direction $direction, string $class): void
    {
        $this->assertSame($class, $this->gutter($gutter, 1, 3, $direction)->class($unit));
    }

    /**
     * Gutters and columns, with the width left for each column.
     *
     * @return array<string, array{Size, Size, list<string>}>
     */
    public static function widths(): array
    {
        return [
            'a single column' => [Size::pixels(20), Size::percent(100), ['100%']],
            'percent' => [Size::percent(5), Size::percent(50), ['47.5%', '47.5%']],
            'a gutter in pixels' => [Size::pixels(30), Size::percent(50), ['47.5%', '47.5%']],
            'pixels' => [Size::pixels(20), Size::pixels(300), ['290px', '290px']],
            'a gutter in percent' => [Size::percent(2), Size::pixels(300), ['294px', '294px']],
            'pixels left over' => [Size::pixels(20), Size::pixels(190), ['177px', '177px', '176px']],
            'no room' => [Size::pixels(700), Size::pixels(300), ['0px', '0px']],
        ];
    }

    /**
     * Gutters and columns, with the padding in each direction.
     *
     * @return array<string, array{Size, Unit, int, int, string, string}>
     */
    public static function paddings(): array
    {
        return [
            'a single column' => [Size::pixels(15), Unit::Pixel, 0, 1, '0px 0px 0px 0px', '0px 0px 0px 0px'],
            'the first column' => [Size::pixels(15), Unit::Pixel, 0, 3, '0px 8px 0px 0px', '0px 0px 0px 8px'],
            'a column in between' => [Size::pixels(15), Unit::Pixel, 1, 3, '0px 8px 0px 7px', '0px 7px 0px 8px'],
            'the last column' => [Size::pixels(15), Unit::Pixel, 2, 3, '0px 0px 0px 7px', '0px 7px 0px 0px'],
            'percent' => [Size::pixels(15), Unit::Percent, 1, 3, '0% 1.25% 0% 1.25%', '0% 1.25% 0% 1.25%'],
        ];
    }

    /**
     * Columns and their padding once stacked.
     *
     * @return array<string, array{int, int, string}>
     */
    public static function stacks(): array
    {
        return [
            'a single column' => [0, 1, '0% 0% 0% 0%'],
            'the first column' => [0, 3, '0% 0% 2.5% 0%'],
            'a column in between' => [1, 3, '2.5% 0% 2.5% 0%'],
            'the last column' => [2, 3, '2.5% 0% 0% 0%'],
        ];
    }

    /**
     * Gutters and the class of the second column of three.
     *
     * @return array<string, array{Size, Unit, Direction, string}>
     */
    public static function classes(): array
    {
        return [
            'percent' => [Size::pixels(20), Unit::Percent, Direction::LeftToRight, 'mj-column-gutter-3-2-per-3-333333'],
            'pixels' => [Size::percent(2.6), Unit::Pixel, Direction::LeftToRight, 'mj-column-gutter-3-2-px-16'],
            'right to left' => [Size::percent(5), Unit::Percent, Direction::RightToLeft, 'mj-column-gutter-3-2-per-5-rtl'],
        ];
    }

    /**
     * Gutter of one column in a section of 600 pixels.
     */
    private function gutter(Size $size, int $index, int $total, Direction $direction = Direction::LeftToRight): Gutter
    {
        return new Gutter($size, 600, $direction, $index, $total);
    }
}
