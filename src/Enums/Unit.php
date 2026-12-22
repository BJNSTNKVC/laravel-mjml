<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Enums;

enum Unit: string
{
    case Pixel = 'px';
    case Percent = '%';

    /**
     * Whether sizes are in pixels.
     */
    public function isPixel(): bool
    {
        return $this === self::Pixel;
    }

    /**
     * Whether sizes are in percent.
     */
    public function isPercent(): bool
    {
        return $this === self::Percent;
    }

    /**
     * Name of the unit in CSS classes.
     */
    public function token(): string
    {
        return match ($this) {
            self::Pixel => 'px',
            self::Percent => 'per',
        };
    }
}
