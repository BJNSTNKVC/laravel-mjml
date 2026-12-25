<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\HtmlAttributes\View\Components;

use Bjnstnkvc\Mjml\View\HeadComponent;
use Illuminate\Support\Collection;

class HtmlAttributes extends HeadComponent
{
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
