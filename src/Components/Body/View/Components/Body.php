<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Body\View\Components;

use Bjnstnkvc\Mjml\Concerns\LeavesOutText;
use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Override;

class Body extends BodyComponent
{
    use LeavesOutText;

    /**
     * Create a new component instance.
     *
     * @param  string|null  $backgroundColor  Color behind the email.
     * @param  string|null  $cssClass  CSS classes of the body tag.
     * @param  string|null  $id  ID of the body tag.
     * @param  string  $width  Width of the email, in pixels.
     */
    public function __construct(
        public readonly ?string $backgroundColor = null,
        public readonly ?string $cssClass = null,
        public readonly ?string $id = null,
        public readonly string $width = '600px',
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::body', [
            'email' => $this->parent,
        ]);
    }

    /**
     * Width this component leaves for its children, in pixels.
     */
    #[Override]
    public function innerWidth(): float
    {
        return (float) $this->width;
    }
}
