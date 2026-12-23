<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Attributes\View\Components;

use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Contracts\View\View;
use Override;

class MjClass extends Component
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

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::class');
    }
}
