<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Breakpoint\View\Components;

use Bjnstnkvc\Mjml\View\HeadComponent;
use Illuminate\Support\Str;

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
        $width = Str::of($this->width ?? '')->trim()->match('~^(\d+(?:\.\d+)?)(?:px)?$~Di');

        return $width->isEmpty() ? null : "{$width}px";
    }
}
