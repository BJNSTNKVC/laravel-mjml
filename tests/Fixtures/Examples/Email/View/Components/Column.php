<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Tests\Fixtures\Examples\Email\View\Components;

use Bjnstnkvc\Mjml\Enums\Side;
use Bjnstnkvc\Mjml\Helpers\Size;
use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Override;

class Column extends BodyComponent
{
    /**
     * Create a new component instance.
     *
     * @param  string|null  $align  Alignment of the cell in classic Outlook.
     * @param  string|null  $border  Border around the contents.
     * @param  string|null  $cssClass  CSS classes of the column.
     * @param  string|null  $innerBorder  Border around the contents, inside the padding.
     * @param  string|null  $padding  Space around the contents.
     * @param  string|null  $paddingLeft  Space left of the contents.
     * @param  string|null  $paddingRight  Space right of the contents.
     * @param  string|null  $width  Width of the column, in pixels or percent.
     */
    public function __construct(
        public readonly ?string $align = null,
        public readonly ?string $border = null,
        public readonly ?string $cssClass = null,
        public readonly ?string $innerBorder = null,
        public readonly ?string $padding = null,
        public readonly ?string $paddingLeft = null,
        public readonly ?string $paddingRight = null,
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
        return $this->view('mjml::column');
    }

    /**
     * Width of the column, in pixels.
     */
    public function outerWidth(): float
    {
        if ($this->width === null || $this->width === '') {
            return $this->containerWidth() / $this->siblings();
        }

        $size = Size::parse($this->width, decimals: true);

        return $size->toPixels($this->containerWidth())->value;
    }

    /**
     * Styles for the Outlook cell around this component.
     *
     * @return array<string, string|null>
     */
    #[Override]
    public function outlookStyles(): array
    {
        return ['vertical-align' => 'top', 'width' => (int) $this->outerWidth().'px'];
    }

    /**
     * Width this component leaves for its children, in pixels.
     */
    #[Override]
    public function innerWidth(): float
    {
        return $this->outerWidth()
            - $this->spacing()
            - $this->borderSize(Side::Left, 'inner-border')
            - $this->borderSize(Side::Right, 'inner-border');
    }
}
