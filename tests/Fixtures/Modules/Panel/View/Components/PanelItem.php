<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Fixtures\Modules\Panel\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class PanelItem extends Component
{
    /**
     * Get the view that represents the component.
     */
    public function render(): View
    {
        return $this->view('mjml::panel-item');
    }
}
