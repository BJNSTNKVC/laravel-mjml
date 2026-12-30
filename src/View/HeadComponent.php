<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\View;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;

abstract class HeadComponent extends Component
{
    /**
     * Get the view or markup that represents the component.
     */
    public function render(): View|Htmlable
    {
        return new HtmlString;
    }
}
