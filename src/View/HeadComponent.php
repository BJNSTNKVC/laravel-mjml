<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\View;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;
use Override;

abstract class HeadComponent extends Component
{
    /**
     * Get the view or markup that represents the component.
     */
    #[Override]
    public function render(): View|Htmlable
    {
        return new HtmlString;
    }
}
