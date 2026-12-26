<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Helpers;

class Number
{
    /**
     * Read the whole number a value starts with.
     */
    public static function parse(?string $value): ?int
    {
        $isNumber = preg_match('~^\s*[+-]?\d~', (string) $value) === 1;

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

        return (string) preg_replace('~\.0$~', '', $number);
    }
}
