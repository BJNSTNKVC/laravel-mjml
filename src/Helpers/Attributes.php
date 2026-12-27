<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Helpers;

use Illuminate\Support\Str;
use Stringable;

class Attributes
{
    /**
     * Unify how attributes are written, leaving out those without a value.
     *
     * @param  iterable<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public static function normalize(iterable $attributes): array
    {
        $normalized = [];

        foreach ($attributes as $name => $value) {
            if ($value === null) {
                continue;
            }

            $name = Str::camel($name);
            $value = match (true) {
                is_bool($value) => $value ? 'true' : 'false',
                is_scalar($value), $value instanceof Stringable => self::decode((string) $value),
                default => $value,
            };

            $normalized[$name] = is_string($value) && Str::endsWith($name, ['color', 'Color'])
                ? self::color($value)
                : $value;
        }

        return $normalized;
    }

    /**
     * Decode the entities in a value.
     */
    public static function decode(string $value): string
    {
        // Views escape every attribute they print, so an entity that was already in
        // the markup would end up in the email escaped twice. We will decode them
        // here first, which leaves the escaping entirely up to the views.
        return html_entity_decode($value, ENT_QUOTES | ENT_HTML5);
    }

    /**
     * Write out a short color.
     */
    private static function color(string $color): string
    {
        return (string) Str::replaceMatches('~^#(\w)(\w)(\w)$~D', '#$1$1$2$2$3$3', $color);
    }
}
