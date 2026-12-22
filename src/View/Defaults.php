<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\View;

use Illuminate\Support\Collection;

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
     * @return array<string, mixed>
     */
    public function for(string $tag, string $classes = '', string $outer = ''): array
    {
        $attributes = [...$this->tags['mj-all'] ?? [], ...$this->tags[$tag] ?? []];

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

        $name = is_string($attributes['name'] ?? null) ? $attributes['name'] : '';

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
        $css = [];

        foreach (explode(' ', $classes) as $class) {
            $attributes = [...$attributes, ...$this->classes[$class] ?? []];
            $css[] = $this->classes[$class]['cssClass'] ?? null;
        }

        if (! isset($attributes['cssClass'])) {
            return $attributes;
        }

        // A later class replaces the attributes of the ones before it, but their CSS
        // classes are an exception. MJML adds those together, so we will join all
        // of them here instead of only keeping the ones of the last class.
        $cssClass = Collection::make($css)
            ->filter(fn (mixed $class): bool => is_string($class))
            ->implode(' ');

        return [...$attributes, 'cssClass' => $cssClass];
    }

    /**
     * Attributes that classes set for a tag inside them.
     *
     * @return array<string, mixed>
     */
    private function nested(string $classes, string $tag): array
    {
        return Collection::make(explode(' ', $classes))
            ->flatMap(fn (string $class): array => $this->nested[$class][$tag] ?? [])
            ->all();
    }
}
