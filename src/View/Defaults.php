<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\View;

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
     * Read the defaults an email sets in its head.
     */
    public static function of(Component $email): self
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
