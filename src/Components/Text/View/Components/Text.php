<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Text\View\Components;

use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Override;

class Text extends BodyComponent
{
    /**
     * Create a new component instance.
     *
     * @param  string  $align  Horizontal alignment of the text.
     * @param  string  $color  Color of the text.
     * @param  string|null  $containerBackgroundColor  Color behind the cell around the text.
     * @param  string|null  $cssClass  CSS classes of the cell around the text.
     * @param  string  $fontFamily  Fonts of the text, in order of preference.
     * @param  string  $fontSize  Size of the text, in pixels.
     * @param  string|null  $fontStyle  Style of the text.
     * @param  string|null  $fontWeight  Thickness of the text.
     * @param  string|null  $height  Height of the text block.
     * @param  string|null  $letterSpacing  Space between the letters.
     * @param  string  $lineHeight  Space between the lines.
     * @param  string  $padding  Space around the text.
     * @param  string|null  $paddingBottom  Space below the text.
     * @param  string|null  $paddingLeft  Space left of the text.
     * @param  string|null  $paddingRight  Space right of the text.
     * @param  string|null  $paddingTop  Space above the text.
     * @param  string|null  $textDecoration  Lines drawn through, over or under the text.
     * @param  string|null  $textTransform  Capitalization of the text.
     */
    public function __construct(
        public readonly string $align = 'left',
        public readonly string $color = '#000000',
        public readonly ?string $containerBackgroundColor = null,
        public readonly ?string $cssClass = null,
        public readonly string $fontFamily = 'Ubuntu, Helvetica, Arial, sans-serif',
        public readonly string $fontSize = '13px',
        public readonly ?string $fontStyle = null,
        public readonly ?string $fontWeight = null,
        public readonly ?string $height = null,
        public readonly ?string $letterSpacing = null,
        public readonly string $lineHeight = '1',
        public readonly string $padding = '10px 25px',
        public readonly ?string $paddingBottom = null,
        public readonly ?string $paddingLeft = null,
        public readonly ?string $paddingRight = null,
        public readonly ?string $paddingTop = null,
        public readonly ?string $textDecoration = null,
        public readonly ?string $textTransform = null,
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::text');
    }
}
