<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Preview\View\Components;

use Bjnstnkvc\Mjml\View\HeadComponent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Override;

class Preview extends HeadComponent
{
    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::preview');
    }

    /**
     * Render nothing in the place the preview was written.
     */
    #[Override]
    public function toHtml(): string
    {
        return '';
    }

    /**
     * Hidden text at the start of the body.
     */
    public function hidden(): HtmlString
    {
        $html = Str::trim(parent::toHtml());

        return new HtmlString($html);
    }
}
