<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Helpers;

use BackedEnum;
use Countable;
use DateTimeInterface;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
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
     * Whether a value counts as true in JavaScript.
     */
    public static function isSomething(mixed $value): bool
    {
        // JavaScript takes every list and object for true, also one with nothing in
        // it. Objects that stand for a text are the exception, as the values they
        // come from were a text there too, which is only false without letters.
        return match (true) {
            is_array($value), $value instanceof Countable => true,
            default => self::isTruthy($value),
        };
    }

    /**
     * Whether a value counts as false in JavaScript.
     */
    public static function isNothing(mixed $value): bool
    {
        return ! self::isSomething($value);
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

    /**
     * Number of items or characters.
     */
    public static function count(mixed $value): int
    {
        return match (true) {
            is_countable($value) => count($value),
            is_scalar($value), $value instanceof Stringable => Str::length((string) $value),
            default => 0,
        };
    }

    /**
     * Items of a list, or characters of a text.
     *
     * @return Collection<array-key, mixed>
     */
    public static function items(mixed $value): Collection
    {
        return match (true) {
            is_iterable($value) => Collection::make(iterator_to_array($value)),
            $value instanceof Arrayable => Collection::make($value->toArray()),
            is_string($value), $value instanceof Stringable => Collection::make(mb_str_split((string) $value)),
            default => new Collection,
        };
    }

    /**
     * Whether two values are the same, whatever their number types.
     */
    public static function equals(mixed $value, mixed $other): bool
    {
        [$value, $other] = [self::plain($value), self::plain($other)];

        $areComparable = (self::isNumber($value) && self::isNumber($other)) || (is_array($value) && is_array($other));

        return $areComparable ? $value == $other : $value === $other;
    }

    /**
     * Whether two values are the same, with the same type.
     */
    public static function identical(mixed $value, mixed $other): bool
    {
        return is_bool($value) === is_bool($other) && self::equals($value, $other);
    }

    /**
     * Whether two values are the same, whatever their type.
     */
    public static function alike(mixed $value, mixed $other): bool
    {
        [$value, $other] = [self::plain($value), self::plain($other)];

        // JavaScript turns a text into a number before it compares it with one, and
        // takes a text without anything in it for zero. Two texts are never read
        // as numbers though, where PHP would do so when both of them look it.
        if (is_string($value) && self::isNumber($other)) {
            [$value, $other] = [$other, $value];
        }

        if (self::isNumber($value) && is_string($other)) {
            $text = Str::trim($other);

            return $text === '' ? $value == 0 : is_numeric($text) && $value == $text;
        }

        return self::equals($value, $other);
    }

    /**
     * Whether a list, dictionary or text has a value.
     */
    public static function contains(mixed $value, mixed $item): bool
    {
        $values = self::plain($value);
        $text = self::plain($item);

        if (is_string($values)) {
            return is_scalar($text) && str_contains($values, (string) $text);
        }

        if (! is_array($values)) {
            return false;
        }

        $keys = Collection::make($values)->keys();
        $hasNames = ! $value instanceof Collection && $keys->contains(fn (int|string $key): bool => is_string($key));

        return Collection::make($hasNames ? $keys : $values)->contains(fn (mixed $other): bool => self::equals($other, $item));
    }

    /**
     * Whether a list or text has a value, compared as PHP does.
     */
    public static function includes(mixed $value, mixed $item): bool
    {
        if (is_iterable($value)) {
            return self::items($value)->contains(
                fn (mixed $other): bool => is_object($item) ? $other === $item : $other == $item,
            );
        }

        $isText = is_string($value) || $value instanceof Stringable;
        $canBeInText = is_string($item) || is_int($item) || is_float($item) || $item instanceof Stringable;

        return $isText && $canBeInText && str_contains((string) $value, (string) $item);
    }

    /**
     * Part of a list or text.
     *
     * @return array<array-key, mixed>|string
     */
    public static function slice(mixed $value, int $start, ?int $length = null): array|string
    {
        if (is_iterable($value)) {
            return array_slice(self::items($value)->all(), $start, $length);
        }

        $isText = is_scalar($value) || $value instanceof Stringable;

        return $isText ? Str::substr((string) $value, $start, $length) : '';
    }

    /**
     * Date of a text, timestamp or other date.
     */
    public static function date(mixed $value = null, ?string $timezone = null): Carbon
    {
        $text = is_scalar($value) || $value instanceof Stringable ? (string) $value : 'now';

        $date = match (true) {
            $value instanceof DateTimeInterface => Carbon::instance($value),
            is_float($value), Str::isMatch('~^-?\d+$~D', $text) => Carbon::createFromTimestamp($text),
            default => Carbon::parse($text),
        };

        return $date->setTimezone($timezone ?? date_default_timezone_get());
    }

    /**
     * Add up two numbers, or join them as texts.
     */
    public static function add(mixed $value, mixed $other): float|int|string
    {
        [$value, $other] = [self::plain($value), self::plain($other)];

        if (is_numeric($value ?? 0) && is_numeric($other ?? 0)) {
            return ($value ?? 0) + ($other ?? 0);
        }

        $texts = Collection::make([$value, $other])->map(fn (mixed $part): string => is_scalar($part) ? (string) $part : '');

        return $texts->implode('');
    }

    /**
     * Numbers up to an end, from zero or a start.
     *
     * @return list<int>
     */
    public static function range(?int $start, ?int $end = null, ?int $step = 1): array
    {
        [$start, $end] = $end === null ? [0, $start ?? 0] : [$start ?? 0, $end];

        $step = $step === null || $step === 0 ? 1 : $step;
        $numbers = [];

        for ($number = $start; $step > 0 ? $number < $end : $number > $end; $number += $step) {
            $numbers[] = $number;
        }

        return $numbers;
    }

    /**
     * Round a number to a number of decimals.
     */
    public static function round(float|int|string|null $value, int $decimals = 0): float
    {
        return (float) sprintf("%.{$decimals}F", $value);
    }

    /**
     * Remainder of a division, with the sign of the divisor.
     */
    public static function remainder(float|int|null $value, float|int|null $divisor): float|int
    {
        $isWhole = ! is_float($value) && ! is_float($divisor);
        $remainder = $isWhole ? (int) $value % (int) $divisor : fmod((float) $value, (float) $divisor);

        return match (true) {
            $remainder == 0 => abs($remainder),
            ($remainder < 0) !== ($divisor < 0) => $remainder + $divisor,
            default => $remainder,
        };
    }

    /**
     * Text with a capital at the start of each word.
     *
     * @param  string  $signs  Characters that a word can come after, besides spaces.
     */
    public static function title(Stringable|float|int|string|null $value, string $signs = '-({[<'): string
    {
        $pattern = '~(?<=[\s'.preg_quote($signs, '~').'])~u';

        return Str::of((string) $value)
            ->lower()
            ->split($pattern)
            ->map(fn (string $word): string => Str::ucfirst($word))
            ->implode('');
    }

    /**
     * Value of an object that stands for one.
     */
    private static function plain(mixed $value): mixed
    {
        return match (true) {
            is_bool($value) => (int) $value,
            $value instanceof BackedEnum => $value->value,
            $value instanceof Arrayable => $value->toArray(),
            $value instanceof Stringable => (string) $value,
            default => $value,
        };
    }

    /**
     * Whether a value is a number.
     */
    private static function isNumber(mixed $value): bool
    {
        return is_int($value) || is_float($value);
    }
}
