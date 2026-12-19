<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\View;

use Closure;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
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
     * @var list<Component>
     */
    protected array $children = [];

    /**
     * Data Blade collected for the view.
     *
     * @var array<string, mixed>
     */
    private array $viewData = [];

    /**
     * Get the view that represents the component.
     */
    #[Override]
    abstract public function render(): View;

    /**
     * Wait for the whole email before rendering the view.
     */
    #[Override]
    public function resolveView(): Closure
    {
        return function (array $data): Htmlable {
            /** @var array<string, mixed> $data */
            $this->viewData = $data;

            $placeholders = app(Placeholders::class);

            return $this->isRoot() ? $placeholders->fill($this) : $placeholders->hold($this);
        };
    }

    /**
     * Copy the component and its contents into an email.
     */
    public function place(?self $parent = null): static
    {
        /** @var ComponentSlot $contents */
        $contents = $this->viewData['slot'];

        $component = clone $this;
        $component->parent = $parent;

        $parts = array_map(
            fn (string|self $part): string|self => $part instanceof self ? $part->place($component) : $part,
            app(Placeholders::class)->split($contents->toHtml()),
        );

        $component->children = array_values(array_filter($parts, fn (string|self $part): bool => $part instanceof self));
        $component->viewData['slot'] = new Slot($contents->toHtml(), $parts);

        return $component;
    }

    /**
     * Render the view, now that the surroundings are known.
     */
    public function toHtml(): string
    {
        return $this->render()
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
     * Number of components sharing the parent, this one included.
     */
    public function siblings(): int
    {
        $siblings = $this->parent->children ?? [$this];

        return count(array_filter($siblings, fn (self $sibling): bool => ! $sibling->isRaw()));
    }

    /**
     * Whether the email starts with this component.
     */
    protected function isRoot(): bool
    {
        return false;
    }

    /**
     * Whether siblings ignore this component when sharing the width.
     */
    protected function isRaw(): bool
    {
        return false;
    }
}
