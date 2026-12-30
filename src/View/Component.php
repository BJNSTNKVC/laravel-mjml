<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\View;

use Bjnstnkvc\Mjml\Helpers\Attributes;
use Bjnstnkvc\Mjml\Helpers\Html;
use Bjnstnkvc\Mjml\Validation\Location;
use Closure;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;
use Illuminate\View\Component as BladeComponent;
use Illuminate\View\ComponentSlot;
use Override;

abstract class Component extends BladeComponent implements Htmlable
{
    /**
     * Component this one is in.
     */
    protected ?Component $parent = null;

    /**
     * Components directly inside this one.
     *
     * @var array<int, Component>
     */
    protected array $children = [];

    /**
     * Position among the parent's contents, comments included.
     */
    protected int $index = 0;

    /**
     * Number of the parent's contents, comments included.
     */
    protected int $total = 1;

    /**
     * Data Blade collected for the view.
     *
     * @var array<string, mixed>
     */
    private array $viewData = [];

    /**
     * Attributes written on the component, by parameter.
     *
     * @var array<string, mixed>
     */
    private array $given = [];

    /**
     * Attributes passed on in an attribute bag, by parameter.
     *
     * @var array<string, mixed>
     */
    private array $passed = [];

    /**
     * Place the component was written in.
     */
    private ?Location $location = null;

    /**
     * Components waiting for the same email.
     */
    private Placeholders $placeholders;

    /**
     * Create the component from the attributes written on it.
     *
     * @param  array<string, mixed>  $data
     */
    #[Override]
    public static function resolve($data): static
    {
        /** @var list<string> $parameters */
        $parameters = static::extractConstructorParameters();

        // Blade adds the attributes of the component around this one to the data, by
        // the names they were written with. We will match the hyphenated ones to
        // parameters too, while anything written on the tag itself still wins.
        [$hyphenated, $written] = Collection::make($data)
            ->partition(fn (mixed $value, string $name): bool => Str::contains($name, '-'));

        $given = Collection::make(Attributes::normalize($hyphenated))
            ->merge(Attributes::normalize($written))
            ->only($parameters)
            ->all();

        $component = parent::resolve($given);
        $component->given = $given;

        return $component;
    }

    /**
     * Get the view or markup that represents the component.
     */
    #[Override]
    abstract public function render(): View|Htmlable;

    /**
     * Render the view, now that the surroundings are known.
     */
    public function toHtml(): string
    {
        $view = $this->render();

        if (! $view instanceof View) {
            return $view->toHtml();
        }

        return $view
            ->with([...$this->viewData, ...$this->data(), 'children' => $this->children])
            ->render();
    }

    /**
     * Wait for the whole email before rendering the view.
     */
    #[Override]
    public function resolveView(): Closure
    {
        return function (array $data): Htmlable {
            /** @var array<string, mixed> $data */
            $this->viewData = $data;

            $this->placeholders = App::make(Placeholders::class);

            return $this->isRoot() ? $this->placeholders->fill($this) : $this->placeholders->hold($this);
        };
    }

    /**
     * Take the attributes Blade passes on in an attribute bag.
     *
     * @param  array<string, mixed>  $attributes
     */
    #[Override]
    public function withAttributes(array $attributes): static
    {
        parent::withAttributes($attributes);

        // The compiled view is what calls this method, so the first step back is the
        // line of the component in there. Once the email is complete, the view is
        // no longer running and there would be no way left to find that line.
        $caller = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1)[0];

        $this->location = new Location($caller['file'] ?? '', $caller['line'] ?? 0);

        /** @var iterable<string, mixed> $bag */
        $bag = $this->attributes->getAttributes();

        /** @var list<string> $parameters */
        $parameters = static::extractConstructorParameters();

        $this->passed = Collection::make(Attributes::normalize($bag))
            ->only($parameters)
            ->diffKeys($this->given)
            ->all();

        return $this;
    }

    /**
     * Names of the attributes Blade no longer passes on.
     *
     * @return array<int, string>
     */
    #[Override]
    public static function ignoredParameterNames(): array
    {
        /** @var list<string> $names */
        $names = parent::ignoredParameterNames();

        return Collection::make($names)
            ->concat(Collection::make($names)->map(fn (string $name): string => Str::kebab($name)))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Copy the component and its contents into an email.
     */
    public function place(Defaults $defaults, Theme $theme, ?self $parent = null): static
    {
        $component = $this->withDefaults($defaults, $theme, $parent);
        $component->parent = $parent;

        // The head is where an email sets its defaults, but MJML does not apply them
        // to the components inside of it. We will give those an empty set, while
        // everything in the body receives the defaults we have been given.
        $inner = $this->componentName === 'mj-head' ? new Defaults : $defaults;

        $markup = $theme->fill($this->markup());
        $parts = [];
        $index = 0;

        foreach ($this->placeholders->split($markup) as $part) {
            if ($part instanceof self) {
                $part = $part->place($inner, $theme, $component);
                $part->index = $index++;
            } else {
                $index += Str::matchAll('~<!--.*?-->~s', $part)->count();
            }

            $parts[] = $part;
        }

        $component->children = self::components($parts);

        foreach ($component->children as $child) {
            $child->total = $index;
        }
        $component->viewData['slot'] = new Slot($markup, $parts);

        return $component;
    }

    /**
     * Components written directly inside this one.
     *
     * @return array<int, Component>
     */
    public function contents(?string $tag = null): array
    {
        return Collection::make(self::components($this->parts()))
            ->filter(fn (self $component): bool => $tag === null || $component->componentName === $tag)
            ->values()
            ->all();
    }

    /**
     * Attributes written on this component, known to it or not.
     *
     * @return array<string, mixed>
     */
    public function written(): array
    {
        /** @var iterable<string, mixed> $unknown */
        $unknown = $this->attributes->getAttributes();

        return [...Attributes::normalize($unknown), ...$this->given];
    }

    /**
     * Names of the attributes this component doesn't have, as written.
     *
     * @return array<int, string>
     */
    public function unknownAttributes(): array
    {
        /** @var iterable<string, mixed> $attributes */
        $attributes = $this->attributes->getAttributes();

        $names = Collection::make($attributes)
            ->reject(fn (mixed $value): bool => $value === null)
            ->keys()
            ->all();

        return static::unknown($names);
    }

    /**
     * Names that aren't attributes of this component.
     *
     * @param  array<int, string>  $names
     * @return array<int, string>
     */
    public static function unknown(array $names): array
    {
        /** @var list<string> $parameters */
        $parameters = static::extractConstructorParameters();
        $known = [...$parameters, 'cssClass', 'mjClass'];

        return Collection::make($names)
            ->reject(fn (string $name): bool => in_array(Str::camel($name), $known, true))
            ->values()
            ->all();
    }

    /**
     * Names of the HTML tags written directly inside this component.
     *
     * @return array<int, string>
     */
    public function elements(): array
    {
        return Placeholders::elements($this->slot());
    }

    /**
     * Names of the values this component needs and a theme lacks.
     *
     * @return array<int, string>
     */
    public function missing(Theme $theme): array
    {
        $texts = Collection::make($this->written())
            ->filter(fn (mixed $value): bool => is_string($value))
            ->push($this->slot())
            ->implode("\n");

        return $theme->missing($texts);
    }

    /**
     * Place this component was written in.
     */
    public function location(): ?Location
    {
        return $this->location;
    }

    /**
     * Remember the place this component was written in.
     */
    public function writtenAt(Location $location): void
    {
        $this->location = $location;
    }

    /**
     * Change the contents, as Blade rendered them.
     *
     * @param  Closure(string): string  $change
     */
    public function rewrite(Closure $change): void
    {
        $this->viewData['slot'] = new ComponentSlot($change($this->slot()));
    }

    /**
     * First component with a tag directly inside this one.
     */
    protected function child(string $tag): ?self
    {
        return Arr::first($this->children, fn (self $component): bool => $component->componentName === $tag);
    }

    /**
     * Closest component of a class around this one.
     *
     * @template TComponent of Component
     *
     * @param  class-string<TComponent>  $class
     * @return TComponent|null
     */
    protected function closest(string $class): ?self
    {
        $component = $this->parent;

        while ($component instanceof self && ! $component instanceof $class) {
            $component = $component->parent;
        }

        return $component;
    }

    /**
     * Contents without the spaces around them.
     */
    protected function content(): string
    {
        return Str::trim($this->slot(), Html::SPACES);
    }

    /**
     * Contents the component renders.
     */
    protected function markup(): string
    {
        return $this->slot();
    }

    /**
     * Attributes the components directly inside this one take over.
     *
     * @return array<string, string>
     */
    protected function childAttributes(): array
    {
        return [];
    }

    /**
     * Whether the email starts with this component.
     */
    protected function isRoot(): bool
    {
        return false;
    }

    /**
     * Copy the component with every attribute it takes.
     */
    private function withDefaults(Defaults $defaults, Theme $theme, ?self $parent): static
    {
        $attributes = $parent instanceof self
            ? $defaults->for($this->componentName, $this->classes() ?? '', $parent->outerClasses(), $parent->childAttributes())
            : [];

        $filled = Arr::map(
            [...$attributes, ...$this->passed, ...$this->given],
            fn (mixed $value): mixed => is_string($value) ? $theme->fill($value) : $value,
        );

        if ($filled === $this->given) {
            return clone $this;
        }

        $component = static::resolve($filled);
        $component->componentName = $this->componentName;
        $component->attributes = $this->attributes;
        $component->viewData = $this->viewData;
        $component->placeholders = $this->placeholders;

        return $component;
    }

    /**
     * Names in the component's mj-class attribute.
     */
    private function classes(): ?string
    {
        $classes = $this->attributes->get('mj-class');

        return is_string($classes) ? $classes : null;
    }

    /**
     * Names in the closest mj-class attribute, from here outwards.
     */
    private function outerClasses(): string
    {
        if (! $this->parent instanceof self) {
            return '';
        }

        return $this->classes() ?? $this->parent->outerClasses();
    }

    /**
     * Contents as Blade rendered them.
     */
    private function slot(): string
    {
        /** @var ComponentSlot $slot */
        $slot = $this->viewData['slot'];

        return $slot->toHtml();
    }

    /**
     * Contents split into text and components.
     *
     * @return list<string|Component>
     */
    private function parts(): array
    {
        return $this->placeholders->split($this->markup());
    }

    /**
     * Components among the parts of a slot.
     *
     * @param  list<string|Component>  $parts
     * @return array<int, Component>
     */
    private static function components(array $parts): array
    {
        return Collection::make($parts)
            ->whereInstanceOf(self::class)
            ->values()
            ->all();
    }
}
