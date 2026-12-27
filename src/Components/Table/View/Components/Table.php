<?php

declare(strict_types=1);

namespace Bjnstnkvc\Mjml\Components\Table\View\Components;

use Bjnstnkvc\Mjml\Helpers\Number;
use Bjnstnkvc\Mjml\Values\Size;
use Bjnstnkvc\Mjml\View\BodyComponent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Override;

class Table extends BodyComponent
{
    /**
     * Create a new component instance.
     *
     * @param  string  $align  Horizontal alignment of the table.
     * @param  string  $border  Border around the table.
     * @param  string  $cellpadding  Space inside the cells, in pixels.
     * @param  string  $cellspacing  Space between the cells, in pixels.
     * @param  string  $color  Color of the text.
     * @param  string|null  $containerBackgroundColor  Color behind the cell around the table.
     * @param  string|null  $cssClass  CSS classes of the cell around the table.
     * @param  string  $fontFamily  Fonts of the text, in order of preference.
     * @param  string  $fontSize  Size of the text, in pixels.
     * @param  string  $lineHeight  Space between the lines.
     * @param  string  $padding  Space around the table.
     * @param  string|null  $paddingBottom  Space below the table.
     * @param  string|null  $paddingLeft  Space left of the table.
     * @param  string|null  $paddingRight  Space right of the table.
     * @param  string|null  $paddingTop  Space above the table.
     * @param  string|null  $role  Role of the table for screen readers.
     * @param  string  $tableLayout  Way the columns get their widths.
     * @param  string  $width  Width of the table.
     */
    public function __construct(
        public readonly string $align = 'left',
        public readonly string $border = 'none',
        public readonly string $cellpadding = '0',
        public readonly string $cellspacing = '0',
        public readonly string $color = '#000000',
        public readonly ?string $containerBackgroundColor = null,
        public readonly ?string $cssClass = null,
        public readonly string $fontFamily = 'Ubuntu, Helvetica, Arial, sans-serif',
        public readonly string $fontSize = '13px',
        public readonly string $lineHeight = '22px',
        public readonly string $padding = '10px 25px',
        public readonly ?string $paddingBottom = null,
        public readonly ?string $paddingLeft = null,
        public readonly ?string $paddingRight = null,
        public readonly ?string $paddingTop = null,
        public readonly ?string $role = null,
        public readonly string $tableLayout = 'auto',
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
        return $this->view('mjml::table');
    }

    /**
     * Width of the table in its HTML attribute.
     */
    public function tableWidth(): ?string
    {
        $isPercent = Size::parse($this->width)->unit->isPercent();

        if ($isPercent || $this->width === 'auto') {
            return $this->width;
        }

        $width = Number::parse($this->width);

        return $width === null ? null : (string) $width;
    }

    /**
     * Whether there is space between the cells.
     */
    public function hasCellspacing(): bool
    {
        $number = Str::replaceMatches('~[^\d.]~', '', $this->cellspacing);

        return (float) $number > 0;
    }
}
