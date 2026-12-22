<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Enums;

enum Position: string
{
    case Top = 'top';
    case Right = 'right';
    case Bottom = 'bottom';
    case Left = 'left';
    case Center = 'center';

    /**
     * Whether it only places something from left to right.
     */
    public function isHorizontal(): bool
    {
        return $this === self::Left || $this === self::Right;
    }

    /**
     * Whether it only places something from top to bottom.
     */
    public function isVertical(): bool
    {
        return $this === self::Top || $this === self::Bottom;
    }

    /**
     * Whether it places something in the middle.
     */
    public function isCenter(): bool
    {
        return $this === self::Center;
    }

    /**
     * Distance from the top or left, in percent.
     */
    public function percentage(): int
    {
        return match ($this) {
            self::Top, self::Left => 0,
            self::Center => 50,
            self::Bottom, self::Right => 100,
        };
    }
}
