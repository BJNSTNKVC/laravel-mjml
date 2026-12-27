<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\HtmlAttributes\View\Components;

use Bjnstnkvc\Mjml\Helpers\Attributes;
use Bjnstnkvc\Mjml\View\HeadComponent;
use Illuminate\Support\Str;

class HtmlAttribute extends HeadComponent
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
     * Value of the attribute, without entities.
     */
    public function text(): string
    {
        $content = $this->content();

        return Attributes::decode($content);
    }

    /**
     * Whether a tag can have an attribute with this name.
     */
    public function hasValidName(): bool
    {
        return Str::isMatch('~^[^\s"\'<>/=\x00-\x1F\x7F]+$~D', $this->name ?? '');
    }
}
