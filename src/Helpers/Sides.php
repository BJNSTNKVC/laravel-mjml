<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Helpers;

use Bjnstnkvc\Mjml\Enums\Unit;
use Illuminate\Support\Collection;

readonly class Sides
{
    /**
     * Create a new sides instance.
     *
     * @param  Unit  $unit  Unit of every side.
     * @param  float  $top  Size of the top.
     * @param  float  $right  Size of the right.
     * @param  float  $bottom  Size of the bottom.
     * @param  float  $left  Size of the left.
     */
    public function __construct(
        public Unit $unit,
        public float $top = 0,
        public float $right = 0,
        public float $bottom = 0,
        public float $left = 0,
    ) {
        //
    }

    /**
     * Write the four sides in CSS.
     */
    public function toString(): string
    {
        return Collection::make([$this->top, $this->right, $this->bottom, $this->left])
            ->map(fn (float $side): Size => new Size($side, $this->unit))
            ->map(fn (Size $size): string => $size->normalized()->toString())
            ->implode(' ');
    }
}
