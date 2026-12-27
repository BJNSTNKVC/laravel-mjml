<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Support;

use Bjnstnkvc\Mjml\Helpers\Html;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * @phpstan-type Part array{type: string, value: string, outlook: bool}
 */
class Markup
{
    /**
     * Pattern of the parts an email consists of.
     */
    private const string PARTS = <<<'REGEX'
        ~
            (?<comment><!--\[if[^]]*]>(?:<!--\s*-->|<!-->)?|<!--<!\[endif]-->|<!\[endif]-->|<!--.*?-->)
            | (?<tag></?[a-z!](?:"[^"]*"|'[^']*'|[^"'>])*>)
            | (?<text>[^<]+|<)
        ~isx
        REGEX;

    /**
     * Tags that spaces matter next to.
     */
    private const array INLINE = [
        'a', 'abbr', 'b', 'code', 'del', 'em', 'font', 'i', 'img', 'input', 'ins', 'label', 'mark', 's', 'small',
        'span', 'strike', 'strong', 'sub', 'sup', 'u',
    ];

    /**
     * Put each part of an email on a line, without meaningless differences.
     */
    public static function normalize(string $html): string
    {
        $parts = self::parts(self::ids($html));
        $lines = [];

        foreach ($parts as $index => $part) {
            $lines[] = match ($part['type']) {
                'tag' => self::tag($part['value']),
                'css' => self::css($part['value']),
                'text' => self::text($parts, $index),
                default => self::collapse($part['value']),
            };
        }

        return Collection::make($lines)
            ->filter(fn (string $line): bool => $line !== '')
            ->implode("\n");
    }

    /**
     * Number the random IDs of navbars and carousels.
     */
    private static function ids(string $html): string
    {
        $ids = [];

        return (string) preg_replace_callback(
            '~(?<![0-9a-z])[0-9a-f]{16}(?![0-9a-z])~',
            function (array $match) use (&$ids): string {
                $ids[$match[0]] ??= 'id-'.(count($ids) + 1);

                return $ids[$match[0]];
            },
            $html,
        );
    }

    /**
     * Split an email into comments, tags, styles and text.
     *
     * @return list<Part>
     */
    private static function parts(string $html): array
    {
        preg_match_all(self::PARTS, $html, $matches, PREG_SET_ORDER);

        $parts = [];
        $outlook = false;
        $style = false;

        foreach ($matches as $match) {
            $value = $match[0];
            $type = match (true) {
                isset($match['text']) => $style ? 'css' : 'text',
                isset($match['tag']) => 'tag',
                default => 'comment',
            };

            if ($type === 'tag') {
                $style = self::name($value) === 'style' && ! Str::startsWith($value, '</');
            }

            if ($type === 'comment' && Str::endsWith($value, '<![endif]-->')) {
                $outlook = false;
            }

            $parts[] = ['type' => $type, 'value' => $value, 'outlook' => $outlook];

            if ($type === 'comment' && Str::startsWith($value, '<!--[if') && Str::endsWith($value, ']>')) {
                $outlook = true;
            }
        }

        return $parts;
    }

    /**
     * Sort a tag's attributes and unify how they are written.
     */
    private static function tag(string $tag): string
    {
        $name = self::name($tag);

        if (Str::startsWith($tag, ['</', '<!'])) {
            return self::collapse($tag);
        }

        preg_match_all(
            '~([^\s=/"\'>]+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+)))?~',
            Str::substr($tag, Str::length($name) + 1, -1),
            $matches,
            PREG_SET_ORDER,
        );

        $attributes = [];

        foreach ($matches as $match) {
            $value = html_entity_decode($match[4] ?? $match[3] ?? $match[2] ?? '', ENT_QUOTES | ENT_HTML5);
            $value = match ($match[1]) {
                'class' => self::collapse($value),
                'style' => self::declarations($value),
                default => $value,
            };

            if ($value === '' && in_array($match[1], ['class', 'style'], true)) {
                continue;
            }

            $attributes[] = sprintf(' %s="%s"', $match[1], htmlspecialchars($value, ENT_COMPAT));
        }

        // Only Outlook's XML tags, such as <v:fill />, need the slash.
        $slash = Str::contains($name, ':') && Str::endsWith($tag, '/>') ? ' /' : '';

        // Browsers ignore the slash of a cell that closes itself, and end it where the
        // next cell starts. We will write out its closing tag here, since that is
        // how the components of the package print a cell without contents.
        $end = $name === 'td' && Str::endsWith($tag, '/>') ? "\n</td>" : '';

        $written = Arr::join(Arr::sort($attributes), '');

        return "<{$name}{$written}{$slash}>{$end}";
    }

    /**
     * Unify the spacing of inline styles, keeping their order.
     */
    private static function declarations(string $style): string
    {
        return Str::of($style)
            ->explode(';')
            ->map(fn (string $declaration): string => (string) Str::replaceMatches(['~^([^\s:]+)\s*:\s*~', '~\s+!~'], ['$1:', '!'], self::collapse($declaration)))
            ->filter(fn (string $declaration): bool => $declaration !== '')
            ->implode(';');
    }

    /**
     * Put each rule of a stylesheet on a line.
     */
    private static function css(string $css): string
    {
        return Str::of(self::collapse($css))
            ->replaceMatches(['~\s*([{};,>+\~])\s*~', '~:\s+~', '~;+}~', '~\s+!~'], ['$1', ':', '}', '!'])
            ->replace(['{', '}'], ["{\n", "\n}\n"])
            ->trim(Html::SPACES)
            ->toString();
    }

    /**
     * Drop the spaces around text that a browser drops too.
     *
     * @param  list<Part>  $parts
     */
    private static function text(array $parts, int $index): string
    {
        $text = (string) Str::replaceMatches('~[ \t\r\n\f]+~', ' ', $parts[$index]['value']);

        if (! self::inline($parts, $index, -1)) {
            $text = Str::ltrim($text, ' ');
        }

        if (! self::inline($parts, $index, 1)) {
            $text = Str::rtrim($text, ' ');
        }

        return htmlspecialchars(html_entity_decode($text, ENT_QUOTES | ENT_HTML5), ENT_NOQUOTES);
    }

    /**
     * Whether text touches other text or an inline tag.
     *
     * @param  list<Part>  $parts
     */
    private static function inline(array $parts, int $index, int $step): bool
    {
        $outlook = $parts[$index]['outlook'];

        do {
            $index += $step;
            $part = $parts[$index] ?? null;
        } while ($part !== null && ($part['type'] === 'comment' || $part['outlook'] !== $outlook || self::blank($part)));

        return $part !== null && ($part['type'] === 'text' || in_array(self::name($part['value']), self::INLINE, true));
    }

    /**
     * Whether a part is text with nothing but spaces.
     *
     * @param  Part  $part
     */
    private static function blank(array $part): bool
    {
        return $part['type'] === 'text' && self::collapse($part['value']) === '';
    }

    /**
     * Name of a tag, in lower case.
     */
    private static function name(string $tag): string
    {
        return Str::of($tag)
            ->match('~^[</]*([^\s/>]*)~')
            ->lower()
            ->toString();
    }

    /**
     * Reduce every run of whitespace to one space.
     */
    private static function collapse(string $value): string
    {
        return Str::of($value)
            ->replaceMatches('~[ \t\r\n\f]+~', ' ')
            ->trim(' ')
            ->toString();
    }
}
