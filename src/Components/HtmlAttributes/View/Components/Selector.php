<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\HtmlAttributes\View\Components;

use Bjnstnkvc\Mjml\View\HeadComponent;
use Illuminate\Support\Collection;

class Selector extends HeadComponent
{
    /**
     * Create a new component instance.
     *
     * @param  string|null  $path  CSS selector of the elements to add attributes to.
     */
    public function __construct(
        public readonly ?string $path = null,
    ) {
        //
    }

    /**
     * Values of the attributes to add, by name.
     *
     * @return array<array-key, string>
     */
    public function values(): array
    {
        return Collection::make($this->children)
            ->whereInstanceOf(HtmlAttribute::class)
            ->filter(fn (HtmlAttribute $attribute): bool => $attribute->hasValidName())
            ->mapWithKeys(fn (HtmlAttribute $attribute): array => [(string) $attribute->name => $attribute->text()])
            ->all();
    }
}
