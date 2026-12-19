<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Fixtures\Sizing\Email\View\Components;

use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Contracts\View\View;
use Override;

class Column extends Component
{
    /**
     * Create a new component instance.
     *
     * @param  string|null  $width  Width of the column, in pixels or percent.
     * @param  string  $paddingLeft  Space left of the contents, in pixels.
     * @param  string  $paddingRight  Space right of the contents, in pixels.
     */
    public function __construct(
        public readonly ?string $width = null,
        public readonly string $paddingLeft = '0px',
        public readonly string $paddingRight = '0px',
    ) {}

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return view('mjml::column');
    }

    /**
     * Width of the column, in pixels.
     */
    public function outerWidth(): float
    {
        return match (true) {
            $this->width === null => $this->containerWidth() / $this->siblings(),
            str_ends_with($this->width, '%') => $this->containerWidth() * (float) $this->width / 100,
            default => (float) $this->width,
        };
    }

    /**
     * Width this component leaves for its children, in pixels.
     */
    #[Override]
    public function innerWidth(): float
    {
        return $this->outerWidth() - (int) $this->paddingLeft - (int) $this->paddingRight;
    }
}
