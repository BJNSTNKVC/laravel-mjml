<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Raw\View\Components;

use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Override;

class Raw extends BodyComponent
{
    /**
     * Create a new component instance.
     *
     * @param  string|null  $position  Place in the document the contents go to.
     */
    public function __construct(
        public readonly ?string $position = null,
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::raw');
    }

    /**
     * Render the contents without adding any space after them.
     */
    #[Override]
    public function toHtml(): string
    {
        return rtrim(parent::toHtml());
    }

    /**
     * Whether siblings ignore this component when sharing the width.
     */
    #[Override]
    public function isRaw(): bool
    {
        return true;
    }

    /**
     * Whether the contents go before the document.
     */
    public function isFileStart(): bool
    {
        return $this->position === 'file-start';
    }
}
