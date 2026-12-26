<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css\Selectors\Enums;

enum Operator: string
{
    case Equals = '=';
    case HasWord = '~=';
    case StartsWithWord = '|=';
    case StartsWith = '^=';
    case EndsWith = '$=';
    case Contains = '*=';

    /**
     * Whether the value of an attribute fits the expected one.
     */
    public function compares(string $actual, string $expected): bool
    {
        if ($this === self::Equals) {
            return $actual === $expected;
        }

        if ($this === self::StartsWithWord) {
            return $actual === $expected || str_starts_with($actual, "{$expected}-");
        }

        if ($expected === '') {
            return false;
        }

        return match ($this) {
            self::HasWord => in_array($expected, (array) preg_split('~\s+~', $actual), true),
            self::StartsWith => str_starts_with($actual, $expected),
            self::EndsWith => str_ends_with($actual, $expected),
            self::Contains => str_contains($actual, $expected),
        };
    }
}
