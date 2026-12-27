<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Css;

use Bjnstnkvc\Mjml\Helpers\Html;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Syntax
{
    /**
     * Pattern of a string.
     */
    public const string STRING = '"(?:\\\\.|[^"\\\\])*+"|\'(?:\\\\.|[^\'\\\\])*+\'';

    /**
     * Pattern of round brackets with everything in them.
     */
    public const string ARGUMENTS = '(\((?:'.self::STRING.'|[^()"\']++|(?-1)|["\'])*+\))';

    /**
     * Pattern of square brackets with everything in them.
     */
    private const string ATTRIBUTE = '\[(?:'.self::STRING.'|[^]"\']++|["\'])*+]';

    /**
     * Pattern of a value that can go in any declaration.
     */
    private const string VALUE = '([\w\s#%.,+/-]|\((?1)*+\))*+';

    /**
     * Whether a value can't end the declaration it goes in.
     */
    public static function isSafe(string $value): bool
    {
        return Str::isMatch('~^'.self::VALUE.'$~D', $value);
    }

    /**
     * Split CSS at a character, leaving out empty pieces.
     *
     * @return array<int, string>
     */
    public static function split(string $css, string $character): array
    {
        return Collection::make(self::pieces($css, $character))
            ->filter(fn (string $piece): bool => $piece !== '')
            ->values()
            ->all();
    }

    /**
     * Split CSS at a character, outside of strings and brackets.
     *
     * @return array<int, string>
     */
    public static function pieces(string $css, string $character): array
    {
        $skipped = self::STRING.'|'.self::ARGUMENTS.'|'.self::ATTRIBUTE;

        return Str::of($css)
            ->split("~(?:{$skipped})(*SKIP)(*FAIL)|{$character}~s")
            ->map(fn (string $piece): string => Str::trim($piece, Html::SPACES))
            ->all();
    }

    /**
     * Leave the comments out of CSS.
     */
    public static function withoutComments(string $css): string
    {
        $string = self::STRING;

        return (string) Str::replaceMatches("~(?:{$string})(*SKIP)(*FAIL)|/\*.*?(?:\*/|\z)~s", ' ', $css);
    }
}
