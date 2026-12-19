<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components;

use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Contracts\View\View;
use Override;

class Image extends Component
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
    ) {}

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return view('mjml::image');
    }
}
