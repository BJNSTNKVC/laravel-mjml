<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Helpers;

use Illuminate\Support\Str;

class Html
{
    /**
     * Characters HTML and CSS see as spaces.
     */
    public const string SPACES = " \t\r\n\f";

    /**
     * Pattern of the parts an email consists of.
     */
    private const string PARTS = <<<'REGEX'
        ~
            (?<comment><!--\[if[^]]*]>(?:<!-->)?|<!--.*?-->)
            | (?<raw><(script|textarea|pre)\b.*?</\3\s*>)
            | (?<styles><style\b.*?</style\s*>)
            | (?<preserved>
                <(?<name>[a-z][\w:-]*)
                (?=\s[^>]*?(?<=\s)style\s*=\s*(?:"[^"]*|'[^']*)\bwhite-space(?:-collapse)?\s*:\s*(?:pre|break))
                [^>]*>
                (?<contents>(?:(?!</?\k<name>[\s>]).|<\k<name>[\s>](?&contents)</\k<name>\s*>)*+)
                </\k<name>\s*>
            )
            | (?<tag></?[a-z!](?:"[^"]*"|'[^']*'|[^"'>])*+>)
            | (?<text>[^<]++|<)
        ~isx
        REGEX;

    /**
     * Pattern of the quotes and comments in a tag or stylesheet.
     */
    private const string QUOTED = '"[^"]*"|\'[^\']*\'|/\*.*?\*/';

    /**
     * Pattern of the quotes, entities and brackets in an inline style.
     */
    private const string VALUES = '\'[^\']*\'|&quot;.*?&quot;|&\#0?39;.*?&\#0?39;|&[^;\s]+;|\([^)]*\)';

    /**
     * Tags that never have contents.
     */
    private const array VOID = [
        'area', 'base', 'basefont', 'br', 'col', 'command', 'embed', 'frame', 'hr', 'img', 'input', 'isindex', 'keygen',
        'link', 'meta', 'param', 'source', 'track', 'wbr',
    ];

    /**
     * Whether a tag never has contents.
     */
    public static function isVoid(string $tag): bool
    {
        return in_array($tag, self::VOID, true);
    }

    /**
     * Remove the spaces from an email that readers never see.
     */
    public static function minify(string $html): string
    {
        return preg_replace_callback(
            self::PARTS,
            fn (array $match): string => match (true) {
                isset($match['text']) => self::text($match['text']),
                isset($match['tag']) => self::tag($match['tag']),
                isset($match['styles']) => self::collapse($match['styles']),
                default => (string) $match[0],
            },
            $html,
            flags: PREG_UNMATCHED_AS_NULL,
        ) ?? $html;
    }

    /**
     * Reduce the spaces in text, line breaks to one of them.
     */
    private static function text(string $text): string
    {
        return Str::replaceMatches(['~[ \t\f]*[\r\n][ \t\r\n\f]*~', '~[ \t\f]+~'], ["\n", ' '], $text) ?? $text;
    }

    /**
     * Reduce the spaces in a tag and its inline style.
     */
    private static function tag(string $tag): string
    {
        $collapsed = self::collapse($tag);
        $filled = Str::replaceMatches(['~ (?:class|style)=""~i', '~ >$~'], ['', '>'], $collapsed) ?? $collapsed;

        return preg_replace_callback(
            '~(?<= style=")[^"]+(?=")~i',
            fn (array $match): string => self::declarations($match[0]),
            $filled,
        ) ?? $filled;
    }

    /**
     * Remove the spaces around the declarations of an inline style.
     */
    private static function declarations(string $style): string
    {
        $values = self::VALUES;

        $compact = Str::replaceMatches(
            ["~(?:{$values})(*SKIP)(*FAIL)|\s*([:;])\s*~s", "~(?:{$values})(*SKIP)(*FAIL)|\s+~s"],
            ['$1', ' '],
            $style,
        );

        return Str::trim($compact ?? $style, self::SPACES);
    }

    /**
     * Reduce the spaces outside of quotes and comments.
     */
    private static function collapse(string $markup): string
    {
        $quoted = self::QUOTED;

        return Str::replaceMatches("~(?:{$quoted})(*SKIP)(*FAIL)|\s+~s", ' ', $markup) ?? $markup;
    }
}
