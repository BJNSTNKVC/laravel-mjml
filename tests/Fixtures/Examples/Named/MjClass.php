<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Named;

use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Contracts\View\View;
use Override;

class MjClass extends Component
{
    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::nothing');
    }
}
