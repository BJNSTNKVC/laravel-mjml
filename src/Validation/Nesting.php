<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Validation;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Nesting
{
    /**
     * Patterns of the tags MJML allows directly inside each tag.
     */
    private const array CHILDREN = [
        'mjml' => ['mj-body', 'mj-head', 'mj-raw'],
        'mj-accordion' => ['mj-accordion-element', 'mj-raw'],
        'mj-accordion-element' => ['mj-accordion-title', 'mj-accordion-text', 'mj-raw'],
        'mj-accordion-title' => [],
        'mj-accordion-text' => [],
        'mj-attributes' => ['*'],
        'mj-body' => ['mj-raw', 'mj-section', 'mj-wrapper', 'mj-hero'],
        'mj-button' => [],
        'mj-carousel' => ['mj-carousel-image'],
        'mj-carousel-image' => [],
        'mj-column' => ['mj-accordion', 'mj-button', 'mj-carousel', 'mj-divider', 'mj-image', 'mj-raw', 'mj-social', 'mj-spacer', 'mj-table', 'mj-text', 'mj-navbar'],
        'mj-html-attribute' => [],
        'mj-html-attributes' => ['mj-selector'],
        'mj-divider' => [],
        'mj-group' => ['mj-column', 'mj-raw'],
        'mj-head' => ['mj-attributes', 'mj-breakpoint', 'mj-html-attributes', 'mj-font', 'mj-preview', 'mj-style', 'mj-title', 'mj-raw'],
        'mj-hero' => ['mj-accordion', 'mj-button', 'mj-carousel', 'mj-divider', 'mj-image', 'mj-social', 'mj-spacer', 'mj-table', 'mj-text', 'mj-navbar', 'mj-raw'],
        'mj-image' => [],
        'mj-navbar' => ['mj-navbar-link', 'mj-raw'],
        'mj-raw' => [],
        'mj-section' => ['mj-column', 'mj-group', 'mj-raw'],
        'mj-selector' => ['mj-html-attribute'],
        'mj-social' => ['mj-social-element', 'mj-raw'],
        'mj-social-element' => [],
        'mj-spacer' => [],
        'mj-table' => [],
        'mj-text' => [],
        'mj-wrapper' => ['mj-hero', 'mj-raw', 'mj-section'],
    ];

    /**
     * Whether MJML has rules for a tag.
     */
    public static function knows(string $tag): bool
    {
        return isset(self::CHILDREN[$tag]) || self::parents($tag) !== ['mj-attributes'];
    }

    /**
     * Whether MJML has no rules for a tag.
     */
    public static function lacks(string $tag): bool
    {
        return ! self::knows($tag);
    }

    /**
     * Whether a tag may go directly inside another one.
     */
    public static function allows(string $parent, string $child): bool
    {
        if (self::lacks($parent) || self::lacks($child)) {
            return true;
        }

        return Str::is(self::CHILDREN[$parent] ?? [], $child);
    }

    /**
     * Whether a tag may not go directly inside another one.
     */
    public static function forbids(string $parent, string $child): bool
    {
        return ! self::allows($parent, $child);
    }

    /**
     * Tags another one may go directly inside of.
     *
     * @return array<int, string>
     */
    public static function parents(string $child): array
    {
        return Collection::make(self::CHILDREN)
            ->filter(fn (array $children): bool => Str::is($children, $child))
            ->keys()
            ->all();
    }

    /**
     * Whether a tag only takes components, rather than any HTML.
     */
    public static function takesOnlyComponents(string $tag): bool
    {
        return (self::CHILDREN[$tag] ?? []) !== [];
    }

    /**
     * Whether a tag takes any HTML, rather than only components.
     */
    public static function takesHtml(string $tag): bool
    {
        return ! self::takesOnlyComponents($tag);
    }
}
