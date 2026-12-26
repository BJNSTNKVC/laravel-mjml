<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Button\View\Components;

use Bjnstnkvc\Mjml\Enums\Side;
use Bjnstnkvc\Mjml\Helpers\Size;
use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Override;

class Button extends BodyComponent
{
    /**
     * Create a new component instance.
     *
     * @param  string  $align  Horizontal alignment of the button.
     * @param  string  $backgroundColor  Color of the button.
     * @param  string  $border  Border of the button.
     * @param  string|null  $borderBottom  Border below the button.
     * @param  string|null  $borderLeft  Border left of the button.
     * @param  string  $borderRadius  Rounding of the corners.
     * @param  string|null  $borderRight  Border right of the button.
     * @param  string|null  $borderTop  Border above the button.
     * @param  string  $color  Color of the text.
     * @param  string|null  $containerBackgroundColor  Color behind the cell around the button.
     * @param  string|null  $cssClass  CSS classes of the cell around the button.
     * @param  string  $fontFamily  Fonts of the text, in order of preference.
     * @param  string  $fontSize  Size of the text, in pixels.
     * @param  string|null  $fontStyle  Style of the text.
     * @param  string  $fontWeight  Thickness of the text.
     * @param  string|null  $height  Height of the button.
     * @param  string|null  $href  Address the button links to.
     * @param  string  $innerPadding  Space between the edges and the text.
     * @param  string|null  $letterSpacing  Space between the letters.
     * @param  string  $lineHeight  Space between the lines.
     * @param  string|null  $name  Name of the link.
     * @param  string  $padding  Space around the button.
     * @param  string|null  $paddingBottom  Space below the button.
     * @param  string|null  $paddingLeft  Space left of the button.
     * @param  string|null  $paddingRight  Space right of the button.
     * @param  string|null  $paddingTop  Space above the button.
     * @param  string|null  $rel  Relationship of the linked page to the email.
     * @param  string  $target  Window the link opens in.
     * @param  string|null  $textAlign  Horizontal alignment of the text.
     * @param  string  $textDecoration  Lines drawn through, over or under the text.
     * @param  string  $textTransform  Capitalization of the text.
     * @param  string|null  $title  Text shown on hover.
     * @param  string  $verticalAlign  Vertical alignment of the text.
     * @param  string|null  $width  Width of the button.
     */
    public function __construct(
        public readonly string $align = 'center',
        public readonly string $backgroundColor = '#414141',
        public readonly string $border = 'none',
        public readonly ?string $borderBottom = null,
        public readonly ?string $borderLeft = null,
        public readonly string $borderRadius = '3px',
        public readonly ?string $borderRight = null,
        public readonly ?string $borderTop = null,
        public readonly string $color = '#ffffff',
        public readonly ?string $containerBackgroundColor = null,
        public readonly ?string $cssClass = null,
        public readonly string $fontFamily = 'Ubuntu, Helvetica, Arial, sans-serif',
        public readonly string $fontSize = '13px',
        public readonly ?string $fontStyle = null,
        public readonly string $fontWeight = 'normal',
        public readonly ?string $height = null,
        public readonly ?string $href = null,
        public readonly string $innerPadding = '10px 25px',
        public readonly ?string $letterSpacing = null,
        public readonly string $lineHeight = '120%',
        public readonly ?string $name = null,
        public readonly string $padding = '10px 25px',
        public readonly ?string $paddingBottom = null,
        public readonly ?string $paddingLeft = null,
        public readonly ?string $paddingRight = null,
        public readonly ?string $paddingTop = null,
        public readonly ?string $rel = null,
        public readonly string $target = '_blank',
        public readonly ?string $textAlign = null,
        public readonly string $textDecoration = 'none',
        public readonly string $textTransform = 'none',
        public readonly ?string $title = null,
        public readonly string $verticalAlign = 'middle',
        public readonly ?string $width = null,
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::button');
    }

    /**
     * Width the padding and border leave for the text.
     */
    public function contentWidth(): ?string
    {
        if (blank($this->width)) {
            return null;
        }

        $width = Size::parse($this->width);

        if (! $width->isKnown() || $width->unit->isPercent()) {
            return null;
        }

        $padding = $this->paddingSize(Side::Left, 'inner-padding') + $this->paddingSize(Side::Right, 'inner-padding');
        $border = $this->borderSize(Side::Left) + $this->borderSize(Side::Right);

        return $width->with($width->value - $padding - $border)->toString();
    }
}
