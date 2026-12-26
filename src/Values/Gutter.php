<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Values;

use Bjnstnkvc\Mjml\Enums\Direction;
use Bjnstnkvc\Mjml\Enums\Unit;
use Bjnstnkvc\Mjml\Helpers\Number;

readonly class Gutter
{
    /**
     * Create a new gutter instance.
     *
     * @param  Size  $size  Space between two columns.
     * @param  float  $width  Width the columns share, in pixels.
     * @param  Direction  $direction  Direction the columns are laid out in.
     * @param  int  $index  Position of the column, from 0.
     * @param  int  $total  Number of columns.
     */
    public function __construct(
        private Size $size,
        private float $width,
        private Direction $direction,
        private int $index,
        private int $total,
    ) {
        //
    }

    /**
     * Take the column's share of the gutters off its width.
     */
    public function narrow(Size $column): Size
    {
        $gutter = $this->in($column->unit);
        $share = $gutter->value * ($this->total - 1) / $this->total;
        $width = max(0, Number::fixed($column->value - $share));

        if ($column->unit->isPercent()) {
            return $column->with($width);
        }

        // Columns can only be whole pixels wide, so the pixels the gutters leave over
        // are handed out one by one. We will give them to the first columns, so the
        // widths and the gutters still add up to the width that was asked for.
        $whole = floor($width);
        $leftover = Number::round($this->total * ($width - $whole));
        $extra = $this->index < $leftover ? 1 : 0;

        return $column->with($whole + $extra);
    }

    /**
     * Padding of the column next to its neighbours.
     */
    public function padding(Unit $unit): Sides
    {
        $gutter = $this->in($unit)->rounded();
        $half = $gutter->value / 2;

        // An odd number of pixels can't be split in two equal halves. We will round
        // the half after a column up and the half before the next one down, which
        // leaves the gutter between the two of them as wide as it should be.
        $after = $unit->isPixel() ? ceil($half) : $half;
        $before = $unit->isPixel() ? floor($half) : $half;

        $leading = $this->isFirst() ? 0 : $before;
        $trailing = $this->isLast() ? 0 : $after;

        if ($this->direction->isRightToLeft()) {
            return new Sides($unit, right: $leading, left: $trailing);
        }

        return new Sides($unit, right: $trailing, left: $leading);
    }

    /**
     * Padding of the column once the columns are stacked.
     */
    public function stacked(): Sides
    {
        $gutter = $this->in(Unit::Percent);
        $half = $gutter->value / 2;

        $top = $this->isFirst() ? 0 : $half;
        $bottom = $this->isLast() ? 0 : $half;

        return new Sides(Unit::Percent, top: $top, bottom: $bottom);
    }

    /**
     * CSS class that sets the padding on wide screens.
     */
    public function class(Unit $unit): string
    {
        $number = $this->index + 1;
        $size = $this->in($unit)->normalized()->token();
        $suffix = $this->direction->isRightToLeft() ? '-rtl' : '';

        return "mj-column-gutter-{$this->total}-{$number}-{$size}{$suffix}";
    }

    /**
     * Space between two columns, converted to a unit.
     */
    private function in(Unit $unit): Size
    {
        return match ($unit) {
            Unit::Pixel => $this->size->toPixels($this->width),
            Unit::Percent => $this->size->toPercent($this->width),
        };
    }

    /**
     * Whether no column comes before this one.
     */
    private function isFirst(): bool
    {
        return $this->index === 0;
    }

    /**
     * Whether no column comes after this one.
     */
    private function isLast(): bool
    {
        return $this->index + 1 === $this->total;
    }
}
