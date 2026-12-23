<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Style\View\Components;

use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Contracts\View\View;
use Override;

class Style extends Component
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
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::style');
    }

    /**
     * Render nothing in the place the CSS was written.
     */
    #[Override]
    public function toHtml(): string
    {
        return '';
    }

    /**
     * CSS of the component.
     */
    public function css(): string
    {
        return trim(parent::toHtml());
    }

    /**
     * Whether the CSS goes on the elements it matches.
     */
    public function isInline(): bool
    {
        return in_array($this->inline, ['inline', 'true'], true);
    }
}
