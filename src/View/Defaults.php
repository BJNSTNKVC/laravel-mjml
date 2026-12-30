<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\View;

use Bjnstnkvc\Mjml\Helpers\Attributes;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class Defaults
{
    /**
     * Attributes by the tag they are for.
     *
     * @var array<string, array<string, mixed>>
     */
    private array $tags = [];

    /**
     * Attributes by the class they belong to.
     *
     * @var array<string, array<string, mixed>>
     */
    private array $classes = [];

    /**
     * Attributes for tags inside a component with a class.
     *
     * @var array<string, array<string, array<string, mixed>>>
     */
    private array $nested = [];

    /**
     * Defaults of an email and its theme.
     */
    public static function of(Component $email, Theme $theme): self
    {
        return self::shared($theme)->with(self::own($email));
    }

    /**
     * Read the defaults an email sets in its head.
     */
    private static function own(Component $email): self
    {
        $defaults = new self;

        $head = $email->contents('mj-head')[0] ?? null;

        foreach ($head?->contents('mj-attributes') ?? [] as $attributes) {
            foreach ($attributes->contents() as $component) {
                $defaults->add($component);
            }
        }

        return $defaults;
    }

    /**
     * Attributes for a tag, with the ones that win last.
     *
     * @param  string  $classes  Classes of the component.
     * @param  string  $outer  Classes of the closest component around it that has any.
     * @param  array<string, string>  $inherited  Attributes the component it is in passes on.
     * @return array<string, mixed>
     */
    public function for(string $tag, string $classes = '', string $outer = '', array $inherited = []): array
    {
        $attributes = [...$this->tags['mj-all'] ?? [], ...$inherited, ...$this->tags[$tag] ?? []];

        return [...$attributes, ...$this->named($classes), ...$this->nested($outer, $tag)];
    }

    /**
     * Read the defaults a theme sets.
     */
    private static function shared(Theme $theme): self
    {
        $defaults = new self;

        /** @var array<string, array<string, mixed>> $tags */
        $tags = Arr::except($theme->attributes, 'mj-class');

        $defaults->tags = Arr::map($tags, fn (array $attributes): array => Attributes::normalize($attributes));

        /** @var array<string, array<string, mixed>> $classes */
        $classes = $theme->attributes['mj-class'] ?? [];

        foreach ($classes as $name => $attributes) {
            /** @var array<string, array<string, mixed>> $nested */
            $nested = Arr::where($attributes, fn (mixed $value): bool => is_array($value));

            $defaults->classes[$name] = Attributes::normalize(array_diff_key($attributes, $nested));
            $defaults->nested[$name] = Arr::map($nested, fn (array $attributes): array => Attributes::normalize($attributes));
        }

        return $defaults;
    }

    /**
     * Add other defaults, which win over these.
     */
    private function with(self $others): self
    {
        $defaults = new self;

        // Those for a tag win over the ones for all tags, wherever both are set. An
        // email that changes all of its components would then still get those the
        // theme has for a tag, so we will leave out any that the email changes.
        $general = $others->tags['mj-all'] ?? [];
        $tags = Arr::map($this->tags, fn (array $attributes): array => array_diff_key($attributes, $general));

        $defaults->tags = self::merge($tags, $others->tags);
        $defaults->classes = self::merge($this->classes, $others->classes);
        $defaults->nested = $this->nested;

        foreach ($others->nested as $name => $tags) {
            $defaults->nested[$name] = self::merge($this->nested[$name] ?? [], $tags);
        }

        return $defaults;
    }

    /**
     * Merge attributes by name, the last ones winning.
     *
     * @param  array<string, array<string, mixed>>  $attributes
     * @param  array<string, array<string, mixed>>  $others
     * @return array<string, array<string, mixed>>
     */
    private static function merge(array $attributes, array $others): array
    {
        foreach ($others as $name => $values) {
            $attributes[$name] = [...$attributes[$name] ?? [], ...$values];
        }

        return $attributes;
    }

    /**
     * Keep the attributes of a component inside mj-attributes.
     */
    private function add(Component $component): void
    {
        $attributes = $component->written();

        if ($component->componentName !== 'mj-class') {
            $this->tags[$component->componentName] = [...$this->tags[$component->componentName] ?? [], ...$attributes];

            return;
        }

        $name = $attributes['name'] ?? null;

        if (! is_string($name)) {
            return;
        }

        unset($attributes['name']);

        $this->classes[$name] = [...$this->classes[$name] ?? [], ...$attributes];

        foreach ($component->contents() as $child) {
            $this->nested[$name][$child->componentName] = $child->written();
        }
    }

    /**
     * Attributes of classes, the last one winning.
     *
     * @return array<string, mixed>
     */
    private function named(string $classes): array
    {
        $attributes = [];

        foreach (Str::of($classes)->explode(' ') as $class) {
            $own = $this->classes[$class] ?? [];
            $before = $attributes['cssClass'] ?? '';
            $added = $own['cssClass'] ?? '';

            // A later class replaces the attributes of the ones before it, but their CSS
            // classes are an exception. MJML adds those together, so we will join the
            // two here. It still lets a later class with an empty one clear them.
            if (is_string($before) && is_string($added) && $before !== '' && $added !== '') {
                $own['cssClass'] = "{$before} {$added}";
            }

            $attributes = [...$attributes, ...$own];
        }

        return $attributes;
    }

    /**
     * Attributes that classes set for a tag inside them.
     *
     * @return array<string, mixed>
     */
    private function nested(string $classes, string $tag): array
    {
        return Str::of($classes)
            ->explode(' ')
            ->flatMap(fn (string $class): array => $this->nested[$class][$tag] ?? [])
            ->all();
    }
}
