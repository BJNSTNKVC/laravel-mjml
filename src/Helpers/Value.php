<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Helpers;

use Countable;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Stringable;

class Value
{
    /**
     * Whether a value counts as true in most template languages.
     */
    public static function isTruthy(mixed $value): bool
    {
        // PHP takes the text "0" for false and any object for true, even a collection
        // with nothing in it. Template languages see both the other way around, so
        // we will look at what is in a value before we leave the rest up to PHP.
        return match (true) {
            is_string($value) => $value !== '',
            is_float($value) && is_nan($value) => false,
            $value instanceof Countable => count($value) > 0,
            $value instanceof Stringable => (string) $value !== '',
            default => (bool) $value,
        };
    }

    /**
     * Whether a value counts as false in most template languages.
     */
    public static function isFalsy(mixed $value): bool
    {
        return ! self::isTruthy($value);
    }

    /**
     * Whether a value is truthy or the number zero.
     */
    public static function isPresent(mixed $value): bool
    {
        return $value === 0 || $value === 0.0 || self::isTruthy($value);
    }

    /**
     * Whether a value is falsy and not the number zero.
     */
    public static function isMissing(mixed $value): bool
    {
        return ! self::isPresent($value);
    }

    /**
     * Number of items or characters, or its own length.
     */
    public static function length(mixed $value): mixed
    {
        return match (true) {
            is_string($value) => Str::length($value),
            is_array($value) && Arr::exists($value, 'length') => $value['length'],
            is_countable($value) => count($value),
            default => data_get($value, 'length'),
        };
    }
}
