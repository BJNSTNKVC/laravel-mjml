<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Social\View\Components;

use Bjnstnkvc\Mjml\Concerns\LeavesOutText;
use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Override;

class Social extends BodyComponent
{
    use LeavesOutText;

    /**
     * Create a new component instance.
     *
     * @param  string  $align  Horizontal alignment of the networks.
     * @param  string|null  $border  Border of the icons.
     * @param  string  $borderRadius  Rounding of the corners of the icons.
     * @param  string  $color  Color of the text.
     * @param  string|null  $containerBackgroundColor  Color behind the cell around the networks.
     * @param  string|null  $cssClass  CSS classes of the cell around the networks.
     * @param  string  $fontFamily  Fonts of the text, in order of preference.
     * @param  string  $fontSize  Size of the text, in pixels.
     * @param  string|null  $fontStyle  Style of the text.
     * @param  string|null  $fontWeight  Thickness of the text.
     * @param  string|null  $iconHeight  Height of the icons.
     * @param  string|null  $iconPadding  Space around the icons, inside their color.
     * @param  string  $iconSize  Width of the icons.
     * @param  string|null  $innerPadding  Space around each icon.
     * @param  string  $lineHeight  Space between the lines.
     * @param  string  $mode  Whether the networks are in a row or a list.
     * @param  string  $padding  Space around the networks.
     * @param  string|null  $paddingBottom  Space below the networks.
     * @param  string|null  $paddingLeft  Space left of the networks.
     * @param  string|null  $paddingRight  Space right of the networks.
     * @param  string|null  $paddingTop  Space above the networks.
     * @param  string  $textDecoration  Lines drawn through, over or under the text.
     * @param  string|null  $textPadding  Space around the text.
     */
    public function __construct(
        public readonly string $align = 'center',
        public readonly ?string $border = null,
        public readonly string $borderRadius = '3px',
        public readonly string $color = '#333333',
        public readonly ?string $containerBackgroundColor = null,
        public readonly ?string $cssClass = null,
        public readonly string $fontFamily = 'Ubuntu, Helvetica, Arial, sans-serif',
        public readonly string $fontSize = '13px',
        public readonly ?string $fontStyle = null,
        public readonly ?string $fontWeight = null,
        public readonly ?string $iconHeight = null,
        public readonly ?string $iconPadding = null,
        public readonly string $iconSize = '20px',
        public readonly ?string $innerPadding = null,
        public readonly string $lineHeight = '22px',
        public readonly string $mode = 'horizontal',
        public readonly string $padding = '10px 25px',
        public readonly ?string $paddingBottom = null,
        public readonly ?string $paddingLeft = null,
        public readonly ?string $paddingRight = null,
        public readonly ?string $paddingTop = null,
        public readonly string $textDecoration = 'none',
        public readonly ?string $textPadding = null,
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::social', [
            'isHorizontal' => $this->mode === 'horizontal',
        ]);
    }

    /**
     * Attributes the components directly inside this one take over.
     *
     * @return array<string, string>
     */
    #[Override]
    protected function childAttributes(): array
    {
        $attributes = [
            'border' => $this->border,
            'borderRadius' => $this->borderRadius,
            'color' => $this->color,
            'fontFamily' => $this->fontFamily,
            'fontSize' => $this->fontSize,
            'fontStyle' => $this->fontStyle,
            'fontWeight' => $this->fontWeight,
            'iconHeight' => $this->iconHeight,
            'iconPadding' => $this->iconPadding,
            'iconSize' => $this->iconSize,
            'lineHeight' => $this->lineHeight,
            'padding' => filled($this->innerPadding) ? $this->innerPadding : null,
            'textDecoration' => $this->textDecoration,
            'textPadding' => $this->textPadding,
        ];

        return Arr::whereNotNull($attributes);
    }
}
