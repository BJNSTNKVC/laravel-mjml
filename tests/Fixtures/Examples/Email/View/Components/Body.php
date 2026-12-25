<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components;

use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Override;

class Body extends BodyComponent
{
    /**
     * Create a new component instance.
     *
     * @param  string  $width  Width of the email, in pixels.
     */
    public function __construct(
        public readonly string $width = '600px',
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::body');
    }

    /**
     * Width this component leaves for its children, in pixels.
     */
    #[Override]
    public function innerWidth(): float
    {
        return (int) $this->width;
    }
}
