<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Helpers;

use Bjnstnkvc\Mjml\Enums\Position;

readonly class BackgroundPosition
{
    /**
     * Create a new background position instance.
     *
     * @param  string  $x  Horizontal position.
     * @param  string  $y  Vertical position.
     */
    public function __construct(
        public string $x,
        public string $y,
    ) {
        //
    }

    /**
     * Read a position of one or two values, in any order.
     */
    public static function parse(string $position): self
    {
        $values = explode(' ', $position);

        return match (count($values)) {
            1 => self::single($values[0]),
            2 => self::pair($values[0], $values[1]),
            default => new self(Position::Center->value, Position::Top->value),
        };
    }

    /**
     * Distance from the left in whole percent, centered when unknown.
     */
    public function left(): int
    {
        $position = Position::tryFrom($this->x);

        if ($position instanceof Position && ! $position->isVertical()) {
            return $position->percentage();
        }

        return self::percentage($this->x) ?? Position::Center->percentage();
    }

    /**
     * Distance from the top in whole percent, none when unknown.
     */
    public function top(): int
    {
        $position = Position::tryFrom($this->y);

        if ($position instanceof Position && ! $position->isHorizontal()) {
            return $position->percentage();
        }

        return self::percentage($this->y) ?? Position::Top->percentage();
    }

    /**
     * Write the position in CSS, the horizontal one first.
     */
    public function toString(): string
    {
        return "{$this->x} {$this->y}";
    }

    /**
     * Read a single value, centering the other direction.
     */
    private static function single(string $value): self
    {
        $isVertical = Position::tryFrom($value)?->isVertical() ?? false;

        if ($isVertical) {
            return new self(Position::Center->value, $value);
        }

        return new self($value, Position::Center->value);
    }

    /**
     * Read two values, swapping them when the vertical one is first.
     */
    private static function pair(string $first, string $second): self
    {
        $start = Position::tryFrom($first);
        $end = Position::tryFrom($second);

        $startsVertical = $start?->isVertical() ?? false;
        $endsHorizontal = $start?->isCenter() && $end?->isHorizontal();

        if ($startsVertical || $endsHorizontal) {
            return new self($second, $first);
        }

        return new self($first, $second);
    }

    /**
     * Read a percentage as a whole number.
     */
    private static function percentage(string $value): ?int
    {
        $isPercentage = preg_match('~^\d+(\.\d+)?%$~D', $value) === 1;

        return $isPercentage ? (int) $value : null;
    }
}
