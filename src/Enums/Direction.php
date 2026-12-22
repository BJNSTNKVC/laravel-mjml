<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Enums;

enum Direction: string
{
    case LeftToRight = 'ltr';
    case RightToLeft = 'rtl';

    /**
     * Whether contents start on the left.
     */
    public function isLeftToRight(): bool
    {
        return $this === self::LeftToRight;
    }

    /**
     * Whether contents start on the right.
     */
    public function isRightToLeft(): bool
    {
        return $this === self::RightToLeft;
    }
}
