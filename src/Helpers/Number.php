<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Helpers;

use Illuminate\Support\Str;

class Number
{
    /**
     * Read the whole number a value starts with.
     */
    public static function parse(?string $value): ?int
    {
        $isNumber = Str::isMatch('~^\s*[+-]?\d~', (string) $value);

        return $isNumber ? (int) $value : null;
    }

    /**
     * Round a number to a whole one, halves upwards.
     */
    public static function round(float $value): float
    {
        return floor($value + 0.5);
    }

    /**
     * Round a number to six decimals.
     */
    public static function fixed(float $value): float
    {
        return (float) sprintf('%.6F', $value);
    }

    /**
     * Write a number as briefly as it can be read back.
     */
    public static function write(float $value): string
    {
        $number = (string) json_encode($value);

        return Str::chopEnd($number, '.0');
    }
}
