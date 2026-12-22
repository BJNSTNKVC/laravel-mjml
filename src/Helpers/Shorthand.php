<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Helpers;

use Bjnstnkvc\Mjml\Enums\Side;

class Shorthand
{
    /**
     * Value each side takes, by the number of values written.
     */
    private const array SIDES = [
        1 => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0],
        2 => ['top' => 0, 'right' => 1, 'bottom' => 0, 'left' => 1],
        3 => ['top' => 0, 'right' => 1, 'bottom' => 2, 'left' => 1],
        4 => ['top' => 0, 'right' => 1, 'bottom' => 2, 'left' => 3],
    ];

    /**
     * Read one side of a shorthand value, in pixels.
     */
    public static function side(string $value, Side $side): int
    {
        $values = array_slice(preg_split('~\s+~', trim($value)) ?: [], 0, 4);

        $position = self::SIDES[count($values)][$side->value];

        return (int) $values[$position];
    }

    /**
     * Read the width of a shorthand border, in pixels.
     */
    public static function border(string $value): int
    {
        preg_match('~(?:^| )(\d+)~', $value, $matches);

        return (int) ($matches[1] ?? 0);
    }
}
