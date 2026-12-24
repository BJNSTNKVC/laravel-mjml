<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\HtmlAttributes\View\Components;

use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Override;

class HtmlAttributes extends Component
{
    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::html-attributes');
    }

    /**
     * Selectors directly inside the component that have a path.
     *
     * @return array<int, Selector>
     */
    public function selectors(): array
    {
        return Collection::make($this->children)
            ->whereInstanceOf(Selector::class)
            ->reject(fn (Selector $selector): bool => blank($selector->path))
            ->values()
            ->all();
    }
}
