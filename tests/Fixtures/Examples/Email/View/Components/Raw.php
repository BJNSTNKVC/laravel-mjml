<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components;

use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Override;

class Raw extends BodyComponent
{
    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::raw');
    }

    /**
     * Whether siblings ignore this component when sharing the width.
     */
    #[Override]
    public function isRaw(): bool
    {
        return true;
    }
}
