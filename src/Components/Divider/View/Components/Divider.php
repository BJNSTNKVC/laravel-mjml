<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Divider\View\Components;

use Bjnstnkvc\Mjml\Helpers\Size;
use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Override;

class Divider extends BodyComponent
{
    /**
     * Create a new component instance.
     *
     * @param  string  $align  Horizontal alignment of the line.
     * @param  string  $borderColor  Color of the line.
     * @param  string  $borderStyle  Style of the line.
     * @param  string  $borderWidth  Thickness of the line.
     * @param  string|null  $containerBackgroundColor  Color behind the cell around the line.
     * @param  string|null  $cssClass  CSS classes of the cell around the line.
     * @param  string  $padding  Space around the line.
     * @param  string|null  $paddingBottom  Space below the line.
     * @param  string|null  $paddingLeft  Space left of the line.
     * @param  string|null  $paddingRight  Space right of the line.
     * @param  string|null  $paddingTop  Space above the line.
     * @param  string  $width  Length of the line.
     */
    public function __construct(
        public readonly string $align = 'center',
        public readonly string $borderColor = '#000000',
        public readonly string $borderStyle = 'solid',
        public readonly string $borderWidth = '4px',
        public readonly ?string $containerBackgroundColor = null,
        public readonly ?string $cssClass = null,
        public readonly string $padding = '10px 25px',
        public readonly ?string $paddingBottom = null,
        public readonly ?string $paddingLeft = null,
        public readonly ?string $paddingRight = null,
        public readonly ?string $paddingTop = null,
        public readonly string $width = '100%',
    ) {
        //
    }

    /**
     * Get the view that represents the component.
     */
    #[Override]
    public function render(): View
    {
        return $this->view('mjml::divider');
    }

    /**
     * Length of the line in classic Outlook.
     */
    public function outlookWidth(): string
    {
        $available = $this->boxWidth();
        $width = Size::parse($this->width);

        if (! $width->isKnown()) {
            return Size::pixels($available)->toString();
        }

        if ($width->unit->isPercent()) {
            return $width->toPixels($available)->toString();
        }

        return $this->width;
    }
}
