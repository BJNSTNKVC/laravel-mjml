<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css;

use Illuminate\Support\Collection;

class Syntax
{
    /**
     * Pattern of a string.
     */
    private const string STRING = '"(?:\\\\.|[^"\\\\])*+"|\'(?:\\\\.|[^\'\\\\])*+\'';

    /**
     * Pattern of brackets with everything in them.
     */
    private const string BRACKETS = '(\((?:[^()]++|(?1))*+\))|\[[^]]*]';

    /**
     * Split CSS at a character, outside of strings and brackets.
     *
     * @return array<int, string>
     */
    public static function split(string $css, string $character): array
    {
        $skipped = self::STRING.'|'.self::BRACKETS;
        $pieces = preg_split("~(?:{$skipped})(*SKIP)(*FAIL)|{$character}~s", $css) ?: [];

        return Collection::make($pieces)
            ->map(fn (string $piece): string => trim($piece))
            ->filter(fn (string $piece): bool => $piece !== '')
            ->values()
            ->all();
    }

    /**
     * Leave the comments out of CSS.
     */
    public static function withoutComments(string $css): string
    {
        $string = self::STRING;

        return (string) preg_replace("~(?:{$string})(*SKIP)(*FAIL)|/\*.*?(?:\*/|\z)~s", ' ', $css);
    }
}
