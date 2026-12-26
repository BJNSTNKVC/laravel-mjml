<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Accordion\View\Components;

use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Override;

class AccordionTitle extends BodyComponent
{
    /**
     * Create a new component instance.
     *
     * @param  string|null  $backgroundColor  Color behind the title and its icon.
     * @param  string|null  $border  Border below the title.
     * @param  string|null  $color  Color of the text.
     * @param  string|null  $cssClass  CSS classes of the cell the text is in.
     * @param  string|null  $fontFamily  Fonts of the text, in order of preference.
     * @param  string  $fontSize  Size of the text, in pixels.
     * @param  string|null  $fontWeight  Thickness of the text.
     * @param  string|null  $iconAlign  Vertical alignment of the icon.
     * @param  string|null  $iconHeight  Height of the icon.
     * @param  string|null  $iconPosition  Side of the text the icon is on.
     * @param  string|null  $iconUnwrappedAlt  Text shown in place of the closing icon.
     * @param  string|null  $iconUnwrappedUrl  Address of the icon that closes the element.
     * @param  string|null  $iconWidth  Width of the icon.
     * @param  string|null  $iconWrappedAlt  Text shown in place of the opening icon.
     * @param  string|null  $iconWrappedUrl  Address of the icon that opens the element.
     * @param  string  $padding  Space around the text.
     * @param  string|null  $paddingBottom  Space below the text.
     * @param  string|null  $paddingLeft  Space left of the text.
     * @param  string|null  $paddingRight  Space right of the text.
     * @param  string|null  $paddingTop  Space above the text.
     */
    public function __construct(
        public readonly ?string $backgroundColor = null,
        public readonly ?string $border = null,
        public readonly ?string $color = null,
        public readonly ?string $cssClass = null,
        public readonly ?string $fontFamily = null,
        public readonly string $fontSize = '13px',
        public readonly ?string $fontWeight = null,
        public readonly ?string $iconAlign = null,
        public readonly ?string $iconHeight = null,
        public readonly ?string $iconPosition = null,
        public readonly ?string $iconUnwrappedAlt = null,
        public readonly ?string $iconUnwrappedUrl = null,
        public readonly ?string $iconWidth = null,
        public readonly ?string $iconWrappedAlt = null,
        public readonly ?string $iconWrappedUrl = null,
        public readonly string $padding = '16px',
        public readonly ?string $paddingBottom = null,
        public readonly ?string $paddingLeft = null,
        public readonly ?string $paddingRight = null,
        public readonly ?string $paddingTop = null,
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::accordion-title', [
            'isIconLast' => $this->iconPosition === 'right',
        ]);
    }
}
