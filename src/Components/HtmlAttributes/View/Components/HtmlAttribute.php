<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\HtmlAttributes\View\Components;

use Bjnstnkvc\Mjml\Helpers\Attributes;
use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Contracts\View\View;
use Override;

class HtmlAttribute extends Component
{
    /**
     * Create a new component instance.
     *
     * @param  string|null  $name  Name of the attribute to add.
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
        return $this->view('mjml::html-attribute');
    }

    /**
     * Render nothing in the place the value was written.
     */
    #[Override]
    public function toHtml(): string
    {
        return '';
    }

    /**
     * Value of the attribute, without entities.
     */
    public function text(): string
    {
        $html = trim(parent::toHtml());

        return Attributes::decode($html);
    }

    /**
     * Whether a tag can have an attribute with this name.
     */
    public function hasValidName(): bool
    {
        return preg_match('~^[^\s"\'<>/=\x00-\x1F\x7F]+$~D', $this->name ?? '') === 1;
    }
}
