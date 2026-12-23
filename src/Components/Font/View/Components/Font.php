<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Font\View\Components;

use Bjnstnkvc\Mjml\View\Component;
use Illuminate\Contracts\View\View;
use Override;

class Font extends Component
{
    /**
     * Create a new component instance.
     *
     * @param  string|null  $name  Name the font has in a font-family.
     * @param  string|null  $href  Address of the stylesheet with the font.
     */
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $href = null,
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::font');
    }

    /**
     * Address of the stylesheet, safe for a style tag.
     */
    public function url(): string
    {
        $href = trim($this->href ?? '');

        // Entities mean nothing inside of a style tag, so the address can't be escaped
        // the way it is in an attribute. We will encode every character that could
        // end the address or the tag, which still leads to the same stylesheet.
        return (string) preg_replace_callback(
            '~[\x00-\x20\x7F"\'()<>\\\\]~',
            fn (array $match): string => rawurlencode($match[0]),
            $href,
        );
    }
}
