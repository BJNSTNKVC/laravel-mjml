<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Helpers;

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
     * Add the prefix of Blade components to MJML's tags.
     */
    public static function prefix(string $blade): string
    {
        // Blade also compiles what a component returns as a string, once the inside
        // of it has rendered. The placeholders in there are not components, so we
        // will leave them out, or Blade would look for a class to go with them.
        return preg_replace('~(?:'.self::SKIPPED.')(*SKIP)(*FAIL)|'.self::TAG.'~s', '<$1x-', $blade) ?? $blade;
    }
}
