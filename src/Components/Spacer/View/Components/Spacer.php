<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Spacer\View\Components;

use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Override;

class Spacer extends BodyComponent
{
    /**
     * Create a new component instance.
     *
     * @param  string|null  $containerBackgroundColor  Color behind the cell around the space.
     * @param  string|null  $cssClass  CSS classes of the cell around the space.
     * @param  string  $height  Height of the space.
     * @param  string|null  $padding  Space added around the height.
     * @param  string|null  $paddingBottom  Space added below the height.
     * @param  string|null  $paddingLeft  Space added left of the height.
     * @param  string|null  $paddingRight  Space added right of the height.
     * @param  string|null  $paddingTop  Space added above the height.
     */
    public function __construct(
        public readonly ?string $containerBackgroundColor = null,
        public readonly ?string $cssClass = null,
        public readonly string $height = '20px',
        public readonly ?string $padding = null,
        public readonly ?string $paddingBottom = null,
        public readonly ?string $paddingLeft = null,
        public readonly ?string $paddingRight = null,
        public readonly ?string $paddingTop = null,
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::spacer');
    }
}
