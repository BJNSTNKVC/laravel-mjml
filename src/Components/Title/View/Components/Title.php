<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Title\View\Components;

use Bjnstnkvc\Mjml\Helpers\Attributes;
use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Contracts\View\View;
use Override;

class Title extends Component
{
    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::title');
    }

    /**
     * Render nothing in the place the title was written.
     */
    #[Override]
    public function toHtml(): string
    {
        return '';
    }

    /**
     * Title of the email, without entities.
     */
    public function text(): string
    {
        $html = trim(parent::toHtml());

        return Attributes::decode($html);
    }
}
