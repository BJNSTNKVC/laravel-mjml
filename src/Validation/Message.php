<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Validation;

use Illuminate\Support\Arr;

class Message
{
    /**
     * Describe attributes a component doesn't have.
     *
     * @param  non-empty-array<int, string>  $names
     */
    public static function unknownAttributes(array $names): string
    {
        $list = Arr::join($names, ', ');

        return count($names) === 1 ? "Attribute {$list} is illegal" : "Attributes {$list} are illegal";
    }

    /**
     * Describe an HTML tag in a place for components.
     */
    public static function unknownElement(string $tag): string
    {
        return "Element {$tag} doesn't exist or is not registered";
    }

    /**
     * Describe a component that is in the wrong place.
     */
    public static function misplaced(string $tag, string $parent): string
    {
        $parents = Arr::join(Nesting::parents($tag), ', ');

        return "{$tag} cannot be used inside {$parent}, only inside: {$parents}";
    }

    /**
     * Describe a theme the app doesn't have.
     */
    public static function unknownTheme(string $name): string
    {
        return "Theme {$name} doesn't exist";
    }

    /**
     * Describe values a theme doesn't have.
     *
     * @param  non-empty-array<int, string>  $names
     */
    public static function missingValues(array $names, string $theme): string
    {
        $list = Arr::join($names, ', ');

        return "Theme {$theme} has no {$list}";
    }

    /**
     * Describe an email without a body.
     */
    public static function missingBody(): string
    {
        return 'mj-body is missing';
    }
}
