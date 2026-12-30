<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Head\View\Components;

use Bjnstnkvc\Mjml\Concerns\LeavesOutText;
use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Contracts\View\View;

class Head extends Component
{
    use LeavesOutText;

    /**
     * Get the view that represents the component.
     */
    public function render(): View
    {
        return $this->view('mjml::head');
    }
}
