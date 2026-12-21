<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Helpers;

class Breakpoint
{
    /**
     * Widest screen below a breakpoint, in pixels.
     */
    public static function lower(string $breakpoint): string
    {
        if (preg_match('~\d+~', $breakpoint, $matches) !== 1) {
            return $breakpoint;
        }

        return ((int) $matches[0] - 1).'px';
    }
}
