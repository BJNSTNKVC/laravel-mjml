<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components;

use Bjnstnkvc\Mjml\Helpers\Breakpoint;
use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Override;

class Carousel extends BodyComponent
{
    /**
     * Create a new component instance.
     *
     * @param  string  $cssClass  CSS class of the carousel.
     */
    public function __construct(
        public readonly string $cssClass = 'mj-carousel',
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::carousel');
    }

    /**
     * Styles only this component adds to the head.
     */
    #[Override]
    public function componentHeadStyle(string $breakpoint): string
    {
        return '@media only screen and (max-width:'.Breakpoint::lower($breakpoint).") { .{$this->cssClass} { display: none; } }";
    }
}
