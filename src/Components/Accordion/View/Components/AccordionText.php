<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Accordion\View\Components;

use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Override;

class AccordionText extends BodyComponent
{
    /**
     * Create a new component instance.
     *
     * @param  string|null  $backgroundColor  Color behind the text.
     * @param  string|null  $border  Border below the text.
     * @param  string|null  $color  Color of the text.
     * @param  string|null  $cssClass  CSS classes of the cell the text is in.
     * @param  string|null  $fontFamily  Fonts of the text, in order of preference.
     * @param  string  $fontSize  Size of the text, in pixels.
     * @param  string|null  $fontWeight  Thickness of the text.
     * @param  string|null  $letterSpacing  Space between the letters.
     * @param  string  $lineHeight  Space between the lines.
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
        public readonly ?string $letterSpacing = null,
        public readonly string $lineHeight = '1',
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
        return $this->view('mjml::accordion-text');
    }
}
