<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Helpers;

class Outlook
{
    /**
     * Remove the spaces between tags inside conditional comments.
     */
    public static function minify(string $html): string
    {
        return preg_replace_callback(
            '~(<!--\[if\s[^\]]+]>)(.*?)(<!\[endif]-->)~su',
            fn (array $match): string => $match[1].preg_replace(['~(^|>)\s+(<|$)~mu', '~\s{2,}~u'], ['$1$2', ' '], $match[2]).$match[3],
            $html,
        ) ?? $html;
    }

    /**
     * Join conditional comments for Outlook that follow each other.
     */
    public static function merge(string $html): string
    {
        return preg_replace('~<!\[endif]-->\s*?<!--\[if mso \| IE]>~u', '', $html) ?? $html;
    }
}
