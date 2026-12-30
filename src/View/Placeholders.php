<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\View;

use Bjnstnkvc\Mjml\Components\Include\View\Components\MjInclude;
use Bjnstnkvc\Mjml\Validation\Validator;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use LogicException;

class Placeholders
{
    /**
     * Pattern of a placeholder.
     */
    private const string PATTERN = '<mj-placeholder id="(\w+)"></mj-placeholder>';

    /**
     * Components waiting for their email, by ID.
     *
     * @var array<string, Component>
     */
    private array $components = [];

    /**
     * IDs of the components an email has used.
     *
     * @var array<string, true>
     */
    private array $used = [];

    /**
     * Keep a component and put a placeholder in its place.
     */
    public function hold(Component $component): HtmlString
    {
        $id = bin2hex(random_bytes(8));

        $this->components[$id] = $component;

        return new HtmlString("<mj-placeholder id=\"{$id}\"></mj-placeholder>");
    }

    /**
     * Render an email with the components its placeholders stand for.
     */
    public function fill(Component $root): HtmlString
    {
        try {
            $problems = $this->hasIncludes() ? Includes::settle($root, $this) : [];

            $theme = Theme::of($root);

            Validator::check($root, $theme, $problems);

            return new HtmlString($root->place(Defaults::of($root, $theme), $theme)->toHtml());
        } finally {
            $this->components = array_diff_key($this->components, $this->used);
            $this->used = [];
        }
    }

    /**
     * Split markup into text and the components between it.
     *
     * @return list<string|Component>
     */
    public function split(string $html): array
    {
        $parts = [];

        // The pattern captures the IDs, so every second piece is one.
        foreach (Str::of($html)->split('~'.self::PATTERN.'~', flags: PREG_SPLIT_DELIM_CAPTURE) as $index => $piece) {
            if ($piece !== '') {
                $parts[] = $index % 2 === 1 ? $this->find($piece) : $piece;
            }
        }

        return $parts;
    }

    /**
     * Replace the placeholders in markup.
     *
     * @param  Closure(Component, string): string  $replace
     */
    public function replace(string $html, Closure $replace): string
    {
        return (string) preg_replace_callback(
            '~'.self::PATTERN.'~',
            fn (array $match): string => $replace($this->find($match[1]), $match[0]),
            $html,
        );
    }

    /**
     * Leave only the components and comments of markup.
     */
    public static function strip(string $html): string
    {
        preg_match_all('~<!--.*?-->|'.self::PATTERN.'~s', $html, $matches);

        return Arr::join($matches[0], '');
    }

    /**
     * Names of the HTML tags in markup, comments aside.
     *
     * @return array<int, string>
     */
    public static function elements(string $html): array
    {
        /** @var Collection<int, string> $tags */
        $tags = Str::of($html)
            ->replaceMatches('~<!--.*?-->|'.self::PATTERN.'~s', '')
            ->matchAll('~<([a-z][\w:-]*)~i');

        return $tags
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Whether any of the components waiting is an include.
     */
    private function hasIncludes(): bool
    {
        return Collection::make($this->components)->contains(fn (Component $component): bool => $component instanceof MjInclude);
    }

    /**
     * Component a placeholder stands for.
     */
    private function find(string $id): Component
    {
        $this->used[$id] = true;

        return $this->components[$id] ?? throw new LogicException(
            'An MJML component can only be used in the email it was rendered for. Render it again instead of reusing or caching its output.',
        );
    }
}
