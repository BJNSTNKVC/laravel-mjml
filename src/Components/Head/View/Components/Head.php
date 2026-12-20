<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Head\View\Components;

use Bjnstnkvc\Mjml\View\Component;
use Bjnstnkvc\Mjml\View\Placeholders;
use Illuminate\Contracts\View\View;
use Override;

class Head extends Component
{
    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return view('mjml::head');
    }

    /**
     * Contents as Blade rendered them, without text and tags.
     */
    #[Override]
    protected function markup(): string
    {
        return app(Placeholders::class)->strip(parent::markup());
    }
}
