<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Breakpoint\View\Components;

use Bjnstnkvc\Mjml\View\HeadComponent;

class Breakpoint extends HeadComponent
{
    /**
     * Create a new component instance.
     *
     * @param  string|null  $width  Screen width from which columns sit side by side.
     */
    public function __construct(
        public readonly ?string $width = null,
    ) {
        //
    }

    /**
     * Screen width in pixels, safe for a style tag.
     */
    public function screen(): ?string
    {
        $width = trim($this->width ?? '');

        if (preg_match('~^(\d+(?:\.\d+)?)(?:px)?$~Di', $width, $matches) !== 1) {
            return null;
        }

        return "{$matches[1]}px";
    }
}
