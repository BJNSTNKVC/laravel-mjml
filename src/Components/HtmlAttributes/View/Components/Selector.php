<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\HtmlAttributes\View\Components;

use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Override;

class Selector extends Component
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
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::selector');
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
