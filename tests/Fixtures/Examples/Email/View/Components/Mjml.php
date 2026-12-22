<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components;

use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Contracts\View\View;
use Override;

class Mjml extends Component
{
    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::mjml');
    }

    /**
     * Whether the email starts with this component.
     */
    #[Override]
    protected function isRoot(): bool
    {
        return true;
    }
}
