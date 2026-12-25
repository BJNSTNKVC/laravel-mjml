<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components;

use Bjnstnkvc\Mjml\Helpers\Breakpoint;
use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Override;

class Image extends BodyComponent
{
    /**
     * Create a new component instance.
     *
     * @param  string|null  $border  Border of the image.
     * @param  string  $padding  Space around the image.
     * @param  string|null  $paddingLeft  Space left of the image.
     * @param  string|null  $paddingRight  Space right of the image.
     * @param  string|null  $title  Text shown on hover.
     * @param  string|null  $width  Largest width of the image, in pixels.
     */
    public function __construct(
        public readonly ?string $border = null,
        public readonly string $padding = '0',
        public readonly ?string $paddingLeft = null,
        public readonly ?string $paddingRight = null,
        public readonly ?string $title = null,
        public readonly ?string $width = null,
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::image');
    }

    /**
     * Styles every component with this tag adds to the head.
     */
    #[Override]
    public function headStyle(string $breakpoint): string
    {
        $lower = Breakpoint::lower($breakpoint);

        return <<<CSS
            @media only screen and (max-width:{$lower}) {
                table.mj-full-width-mobile { width: 100% !important; }
                td.mj-full-width-mobile { width: auto !important; }
            }
            CSS;
    }
}
