<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Helpers;

use Illuminate\Support\Str;

class Breakpoint
{
    /**
     * Widest screen below a breakpoint, in pixels.
     */
    public static function lower(string $breakpoint): string
    {
        $width = Str::match('~\d+~', $breakpoint);

        if ($width === '') {
            return $breakpoint;
        }

        return ((int) $width - 1).'px';
    }
}
