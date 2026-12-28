<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Helpers;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;

class Tags
{
    /**
     * Pattern of the parts of a view that hold no tags.
     */
    private const string SKIPPED = '\{\{--.*?--}}|(?<!@)@verbatim.*?@endverbatim|(?<!@)@php.*?@endphp|<\?(?:php|=).*?(?:\?>|\z)|\{\{.*?}}|\{!!.*?!!}';

    /**
     * Pattern of the start of an MJML tag.
     */
    private const string TAG = '<(/?)(?=mjml[\s/>]|mj-(?!placeholder\b))';

    /**
     * Prefix MJML's own tags when views can use them.
     */
    public static function prefix(string $blade): string
    {
        return self::disabled() ? $blade : self::withPrefix($blade);
    }

    /**
     * Add the prefix of Blade components to MJML's own tags.
     */
    public static function withPrefix(string $blade): string
    {
        // Blade also compiles what a component returns as a string, once the inside
        // of it has rendered. The placeholders in there are not components, so we
        // will leave them out, or Blade would look for a class to go with them.
        return Str::replaceMatches('~(?:'.self::SKIPPED.')(*SKIP)(*FAIL)|'.self::TAG.'~s', '<$1x-', $blade) ?? $blade;
    }

    /**
     * Whether views can't use MJML's own tags.
     */
    public static function disabled(): bool
    {
        return ! Config::boolean('mjml.tags');
    }
}
