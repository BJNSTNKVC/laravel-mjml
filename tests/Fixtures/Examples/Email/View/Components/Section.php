<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components;

use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Override;

class Section extends BodyComponent
{
    /**
     * Create a new component instance.
     *
     * @param  string|null  $border  Border around the columns.
     * @param  string|null  $borderLeft  Border left of the columns.
     * @param  string|null  $borderRight  Border right of the columns.
     * @param  string  $padding  Space around the columns.
     * @param  string|null  $paddingLeft  Space left of the columns.
     * @param  string|null  $paddingRight  Space right of the columns.
     */
    public function __construct(
        public readonly ?string $border = null,
        public readonly ?string $borderLeft = null,
        public readonly ?string $borderRight = null,
        public readonly string $padding = '20px 0',
        public readonly ?string $paddingLeft = null,
        public readonly ?string $paddingRight = null,
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::section');
    }

    /**
     * Width this component leaves for its children, in pixels.
     */
    #[Override]
    public function innerWidth(): float
    {
        return $this->boxWidth();
    }
}
