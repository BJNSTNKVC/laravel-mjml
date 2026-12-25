<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\View;

use Bjnstnkvc\Mjml\Enums\Side;
use Bjnstnkvc\Mjml\Helpers\Attributes;
use Bjnstnkvc\Mjml\Helpers\Shorthand;
use Bjnstnkvc\Mjml\Validation\Location;
use Closure;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\Component as BladeComponent;
use Illuminate\View\ComponentSlot;
use Override;

abstract class Component extends BladeComponent implements Htmlable
{
    /**
     * Width of an email that doesn't set one, in pixels.
     */
    private const int EMAIL_WIDTH = 600;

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
            ->partition(fn (mixed $value, string $name): bool => str_contains($name, '-'));

        $given = Collection::make(Attributes::normalize($hyphenated))
            ->merge(Attributes::normalize($written))
            ->only($parameters)
            ->all();

        $component = parent::resolve($given);
        $component->given = $given;

        return $component;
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
     * Get the view or markup that represents the component.
     */
    #[Override]
    abstract public function render(): View|Htmlable;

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
     * Wait for the whole email before rendering the view.
     */
    #[Override]
    public function resolveView(): Closure
    {
        return function (array $data): Htmlable {
            /** @var array<string, mixed> $data */
            $this->viewData = $data;

            $this->placeholders = app(Placeholders::class);

            return $this->isRoot() ? $this->placeholders->fill($this) : $this->placeholders->hold($this);
        };
    }

    /**
     * Copy the component and its contents into an email.
     */
    public function place(Defaults $defaults, ?self $parent = null): static
    {
        $component = $this->withDefaults($defaults, $parent);
        $component->parent = $parent;

        // The head is where an email sets its defaults, but MJML does not apply them
        // to the components inside of it. We will give those an empty set, while
        // everything in the body receives the defaults we have been given.
        $inner = $this->componentName === 'mj-head' ? new Defaults : $defaults;

        $parts = [];
        $index = 0;

        foreach ($this->parts() as $part) {
            if ($part instanceof self) {
                $part = $part->place($inner, $component);
                $part->index = $index++;
            } else {
                $index += preg_match_all('~<!--.*?-->~s', $part);
            }

            $parts[] = $part;
        }

        $component->children = self::components($parts);

        foreach ($component->children as $child) {
            $child->total = $index;
        }
        $component->viewData['slot'] = new Slot($this->markup(), $parts);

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
        /** @var list<string> $parameters */
        $parameters = static::extractConstructorParameters();
        $known = [...$parameters, 'cssClass', 'mjClass'];

        /** @var iterable<string, mixed> $attributes */
        $attributes = $this->attributes->getAttributes();

        return Collection::make($attributes)
            ->reject(fn (mixed $value, string $name): bool => $value === null || in_array(Str::camel($name), $known, true))
            ->keys()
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
     * Place this component was written in.
     */
    public function location(): ?Location
    {
        return $this->location;
    }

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
     * Width the parent leaves for this component, in pixels.
     */
    public function containerWidth(): float
    {
        return $this->parent?->innerWidth() ?? self::EMAIL_WIDTH;
    }

    /**
     * Width this component leaves for its children, in pixels.
     */
    public function innerWidth(): float
    {
        return $this->containerWidth();
    }

    /**
     * Width left by the padding and border, in whole pixels.
     */
    public function boxWidth(): int
    {
        return (int) $this->containerWidth() - $this->spacing();
    }

    /**
     * Width of the left and right padding and border, in pixels.
     */
    public function spacing(): int
    {
        $padding = $this->paddingSize(Side::Left) + $this->paddingSize(Side::Right);
        $border = $this->borderSize(Side::Left) + $this->borderSize(Side::Right);

        return $padding + $border;
    }

    /**
     * Padding on one side, in pixels.
     */
    public function paddingSize(Side $side, string $attribute = 'padding'): int
    {
        $padding = $this->value("{$attribute}-{$side->value}");

        if ($padding !== '') {
            return (int) $padding;
        }

        return Shorthand::side($this->value($attribute), $side);
    }

    /**
     * Border on one side, in pixels.
     */
    public function borderSize(Side $side, string $attribute = 'border'): int
    {
        $border = $this->value("{$attribute}-{$side->value}");

        if ($border !== '') {
            return Shorthand::border($border);
        }

        return Shorthand::border($this->value($attribute));
    }

    /**
     * Number of components sharing the parent, this one included.
     */
    public function siblings(): int
    {
        return Collection::make($this->parent->children ?? [$this])
            ->reject(fn (self $sibling): bool => $sibling->isRaw())
            ->count();
    }

    /**
     * Join CSS declarations, leaving out those without a value.
     *
     * @param  array<string, string|null>  $styles
     */
    public function styles(array $styles): string
    {
        $declarations = [];

        foreach ($styles as $property => $value) {
            if ($value !== null) {
                $declarations[] = "{$property}: {$value};";
            }
        }

        return implode(' ', $declarations);
    }

    /**
     * CSS classes for the Outlook markup around this component.
     */
    public function outlookClass(): string
    {
        return (string) preg_replace('~\S+~', '$0-outlook', $this->value('css-class'));
    }

    /**
     * Styles for the Outlook cell around this component.
     *
     * @return array<string, string|null>
     */
    public function outlookStyles(): array
    {
        return [];
    }

    /**
     * Media queries of this component and its children, by class.
     *
     * @return array<string, string>
     */
    public function mediaQueries(): array
    {
        return Collection::make($this->children)
            ->flatMap(fn (self $child): array => $child->mediaQueries())
            ->all();
    }

    /**
     * Styles every component with this tag adds to the head.
     */
    public function headStyle(string $breakpoint): ?string
    {
        return null;
    }

    /**
     * Styles only this component adds to the head.
     */
    public function componentHeadStyle(string $breakpoint): ?string
    {
        return null;
    }

    /**
     * Whether siblings ignore this component when sharing the width.
     */
    public function isRaw(): bool
    {
        return false;
    }

    /**
     * First component with a tag directly inside this one.
     */
    protected function child(string $tag): ?self
    {
        return Arr::first($this->children, fn (self $component): bool => $component->componentName === $tag);
    }

    /**
     * Contents without the spaces around them.
     */
    protected function content(): string
    {
        return trim($this->slot());
    }

    /**
     * Contents the component renders.
     */
    protected function markup(): string
    {
        return $this->slot();
    }

    /**
     * Whether the email starts with this component.
     */
    protected function isRoot(): bool
    {
        return false;
    }

    /**
     * Copy the component with its defaults and passed attributes.
     */
    private function withDefaults(Defaults $defaults, ?self $parent): static
    {
        $attributes = $parent instanceof self
            ? $defaults->for($this->componentName, $this->classes() ?? '', $parent->outerClasses())
            : [];

        if ($attributes === [] && $this->passed === []) {
            return clone $this;
        }

        $component = static::resolve([...$attributes, ...$this->passed, ...$this->given]);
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
     * Value of an attribute.
     */
    private function value(string $attribute): string
    {
        $value = $this->{Str::camel($attribute)} ?? '';

        return is_string($value) ? $value : '';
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
