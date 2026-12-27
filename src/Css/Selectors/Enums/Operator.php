<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css\Selectors\Enums;

use Illuminate\Support\Str;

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
            return $actual === $expected || Str::startsWith($actual, "{$expected}-");
        }

        if ($expected === '') {
            return false;
        }

        return match ($this) {
            self::HasWord => Str::of($actual)->split('~\s+~')->containsStrict($expected),
            self::StartsWith => Str::startsWith($actual, $expected),
            self::EndsWith => Str::endsWith($actual, $expected),
            self::Contains => Str::contains($actual, $expected),
        };
    }
}
