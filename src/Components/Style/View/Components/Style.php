<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Style\View\Components;

use Bjnstnkvc\Mjml\View\HeadComponent;

class Style extends HeadComponent
{
    /**
     * Create a new component instance.
     *
     * @param  string|null  $inline  Whether the CSS goes on the elements it matches.
     */
    public function __construct(
        public readonly ?string $inline = null,
    ) {
        //
    }

    /**
     * CSS of the component.
     */
    public function css(): string
    {
        return $this->content();
    }

    /**
     * Whether the CSS goes on the elements it matches.
     */
    public function isInline(): bool
    {
        return in_array($this->inline, ['inline', 'true'], true);
    }
}
