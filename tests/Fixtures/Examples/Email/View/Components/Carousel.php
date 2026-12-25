<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components;

use Bjnstnkvc\Mjml\Helpers\Breakpoint;
use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Support\HtmlString;
use Override;

class Carousel extends Component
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
     * Get the markup that represents the component.
     */
    #[Override]
    public function render(): HtmlString
    {
        return new HtmlString;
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
