<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components;

use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Contracts\View\View;

class Head extends Component
{
    /**
     * Get the view that represents the component.
     */
    public function render(): View
    {
        return $this->view('mjml::head');
    }
}
