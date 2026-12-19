<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Fixtures\Sizing\Email\View\Components;

use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Contracts\View\View;
use Override;

class Section extends Component
{
    /**
     * Create a new component instance.
     *
     * @param  string  $paddingLeft  Space left of the columns, in pixels.
     * @param  string  $paddingRight  Space right of the columns, in pixels.
     */
    public function __construct(
        public readonly string $paddingLeft = '0px',
        public readonly string $paddingRight = '0px',
    ) {}

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return view('mjml::section');
    }

    /**
     * Width this component leaves for its children, in pixels.
     */
    #[Override]
    public function innerWidth(): float
    {
        return $this->containerWidth() - (int) $this->paddingLeft - (int) $this->paddingRight;
    }
}
