<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\View;

use Bjnstnkvc\Mjml\Enums\Side;
use Bjnstnkvc\Mjml\Helpers\Shorthand;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Override;

abstract class BodyComponent extends Component
{
    /**
     * Width of an email that doesn't set one, in pixels.
     */
    private const int EMAIL_WIDTH = 600;

    /**
     * Get the view that represents the component.
     */
    #[Override]
    abstract public function render(): View;

    /**
     * Width the parent leaves for this component, in pixels.
     */
    public function containerWidth(): float
    {
        if (! $this->parent instanceof self) {
            return self::EMAIL_WIDTH;
        }

        return $this->parent->innerWidth();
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
     * Number of components sharing the parent's width, this one included.
     */
    public function siblings(): int
    {
        return Collection::make($this->parent->children ?? [$this])
            ->whereInstanceOf(self::class)
            ->reject(fn (self $sibling): bool => $sibling->isRaw())
            ->count();
    }

    /**
     * Whether siblings ignore this component when sharing the width.
     */
    public function isRaw(): bool
    {
        return false;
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

        return Arr::join($declarations, ' ');
    }

    /**
     * CSS classes for the Outlook markup around this component.
     */
    public function outlookClass(): string
    {
        return (string) Str::replaceMatches('~\S+~', '$0-outlook', $this->value('css-class'));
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
            ->whereInstanceOf(self::class)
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
     * Value of an attribute.
     */
    private function value(string $attribute): string
    {
        $value = $this->{Str::camel($attribute)} ?? '';

        return is_string($value) ? $value : '';
    }
}
