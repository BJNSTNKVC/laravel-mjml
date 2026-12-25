<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Attributes\View\Components;

use Bjnstnkvc\Mjml\View\HeadComponent;

class MjClass extends HeadComponent
{
    /**
     * Create a new component instance.
     *
     * @param  string|null  $name  Name components use in their mj-class.
     */
    public function __construct(
        public readonly ?string $name = null,
    ) {
        //
    }
}
